<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ExtendedParameterReflection;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\Php\PhpFunctionFromParserNodeReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ClosureType;

use function array_any;
use function array_key_exists;
use function array_key_last;
use function array_slice;
use function assert;
use function is_int;
use function is_string;
use function sprintf;
use function str_contains;

/**
 * Requires a parameter passed as is into a #[\SensitiveParameter] parameter
 * to be marked too, and a marked parameter to be passed only into marked
 * parameters: PHP redacts a trace argument per frame, so an unmarked frame on
 * either side still exposes the value in every trace that runs through it.
 *
 * Only a parameter variable passed directly is followed; a copy, an element
 * or a value derived from it is not. A closure's own parameters are skipped.
 * A spread argument reaches every parameter from its position on.
 * PHPStan describes built-in callees without attributes, so their marks are
 * looked up in BuiltInSensitiveParameters by declaring function or method.
 * A marked parameter passed into a built-in or a callee declared under vendor/
 * is not reported, since the application cannot mark those parameters.
 *
 * @implements Rule<Node>
 */
final readonly class SensitiveParameterForwardingRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.security.sensitiveParameterForwarded';

    /** The attribute of the method call PHPStan derives from a nullsafe one, which is reported on its own. */
    private const string VIRTUAL_NULLSAFE = 'virtualNullsafeMethodCall';

    private SensitiveParameterMarker $sensitiveParameterMarker;

    private BuiltInSensitiveParameters $builtInSensitiveParameters;

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
        $this->sensitiveParameterMarker = new SensitiveParameterMarker();

        $this->builtInSensitiveParameters = new BuiltInSensitiveParameters();
    }

    /** @return list<IdentifierRuleError> */
    private function callErrors(
        CallLike $callLike,
        PhpFunctionFromParserNodeReflection $caller,
        ExtendedMethodReflection|FunctionReflection|null $callee,
        Scope $scope,
    ): array {
        if ($callee === null) {
            return [];
        }

        $errors = [];

        foreach ($callLike->getArgs() as $position => $arg) {
            assert(is_int($position));

            $callerParameter = $this->forwardedParameter($arg, $caller, $scope);

            if (! $callerParameter instanceof ExtendedParameterReflection) {
                continue;
            }

            $targets = $this->targetParameters($callee, $arg, $position);

            foreach ($this->forwardingErrors($caller, $callerParameter, $callee, $targets) as $error) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    private function describe(ExtendedMethodReflection|FunctionReflection $reflection): string
    {
        if ($reflection instanceof ExtendedMethodReflection) {
            return sprintf('%s::%s()', $reflection->getDeclaringClass()->getDisplayName(), $reflection->getName());
        }

        return sprintf('%s()', $reflection->getName());
    }

    private function forwardedParameter(
        Arg $arg,
        ExtendedMethodReflection|FunctionReflection $caller,
        Scope $scope,
    ): ExtendedParameterReflection|null {
        if (! $arg->value instanceof Variable || ! is_string($arg->value->name)) {
            return null;
        }

        $variableName = $arg->value->name;

        if ($this->isClosureParameter($variableName, $scope)) {
            return null;
        }

        foreach ($caller->getVariants() as $extendedParametersAcceptor) {
            foreach ($extendedParametersAcceptor->getParameters() as $parameter) {
                if ($parameter->getName() === $variableName) {
                    return $parameter;
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, array{ExtendedParameterReflection, bool}> $targets
     *
     * @return list<IdentifierRuleError>
     */
    private function forwardingErrors(
        PhpFunctionFromParserNodeReflection $caller,
        ExtendedParameterReflection $callerParameter,
        ExtendedMethodReflection|FunctionReflection $callee,
        array $targets,
    ): array {
        if (! $this->sensitiveParameterMarker->isMarked($callerParameter)) {
            $error = $this->unmarkedForwardingError($caller, $callerParameter, $callee, $targets);

            return $error instanceof IdentifierRuleError ? [$error] : [];
        }

        if ($this->isOutOfReach($callee)) {
            return [];
        }

        return $this->markedForwardingErrors($caller, $callerParameter, $callee, $targets);
    }

    #[Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    private function isClosureParameter(string $variableName, Scope $scope): bool
    {
        $closure = $scope->getAnonymousFunctionReflection();

        if (! $closure instanceof ClosureType) {
            return false;
        }

        return array_any(
            $closure->getParameters(),
            static fn (ParameterReflection $parameterReflection): bool => $parameterReflection->getName()
                === $variableName,
        );
    }

    /** Built-in and vendor/ parameters cannot be marked by the application. */
    private function isOutOfReach(ExtendedMethodReflection|FunctionReflection $callee): bool
    {
        $owner = $callee instanceof FunctionReflection ? $callee : $callee->getDeclaringClass();

        $fileName = $owner->getFileName();

        return $owner->isBuiltin() || ($fileName !== null && str_contains($fileName, '/vendor/'));
    }

    private function isSensitive(
        ExtendedMethodReflection|FunctionReflection $callee,
        ExtendedParameterReflection $parameter,
    ): bool {
        if ($this->sensitiveParameterMarker->isMarked($parameter)) {
            return true;
        }

        if ($callee instanceof FunctionReflection) {
            return $callee->isBuiltin()
                && $this->builtInSensitiveParameters->isSensitiveFunctionParameter(
                    $callee->getName(),
                    $parameter->getName(),
                );
        }

        $declaringClass = $callee->getDeclaringClass();

        return $declaringClass->isBuiltin()
            && $this->builtInSensitiveParameters->isSensitiveMethodParameter(
                $declaringClass->getName(),
                $callee->getName(),
                $parameter->getName(),
            );
    }

    /**
     * @param array<string, array{ExtendedParameterReflection, bool}> $targets
     *
     * @return list<IdentifierRuleError>
     */
    private function markedForwardingErrors(
        ExtendedMethodReflection|FunctionReflection $caller,
        ExtendedParameterReflection $callerParameter,
        ExtendedMethodReflection|FunctionReflection $callee,
        array $targets,
    ): array {
        $errors = [];

        foreach ($targets as [$calleeParameter, $sensitive]) {
            if ($sensitive) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Sensitive parameter $%s of %s is passed to the parameter $%s of %s,'
                . ' which must be marked #[\SensitiveParameter].',
                $callerParameter->getName(),
                $this->describe($caller),
                $calleeParameter->getName(),
                $this->describe($callee),
            ))->identifier(self::IDENTIFIER)->build();
        }

        return $errors;
    }

    /**
     * @param list<ExtendedParameterReflection> $parameters
     *
     * @return list<ExtendedParameterReflection>
     */
    private function parametersFor(array $parameters, Arg $arg, int $position): array
    {
        if ($arg->name instanceof Identifier) {
            foreach ($parameters as $parameter) {
                if ($parameter->getName() === $arg->name->toString()) {
                    return [$parameter];
                }
            }

            return [];
        }

        if (array_key_exists($position, $parameters)) {
            return $arg->unpack ? array_slice($parameters, $position) : [$parameters[$position]];
        }

        $last = array_key_last($parameters);

        if ($last === null || ! $parameters[$last]->isVariadic()) {
            return [];
        }

        return [$parameters[$last]];
    }

    /** @return list<IdentifierRuleError> */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $caller = $scope->getFunction();

        if (! $caller instanceof PhpFunctionFromParserNodeReflection) {
            return [];
        }

        return match (true) {
            $node instanceof FuncCall => $this->callErrors(
                $node,
                $caller,
                $this->resolveFunction($node, $scope),
                $scope,
            ),
            $node instanceof NullsafeMethodCall,
            $node instanceof MethodCall && $node->getAttribute(self::VIRTUAL_NULLSAFE) !== true => $this->callErrors(
                $node,
                $caller,
                $this->resolveInstanceMethod($node, $scope),
                $scope,
            ),
            $node instanceof StaticCall => $this->callErrors(
                $node,
                $caller,
                $this->resolveStaticMethod($node, $scope),
                $scope,
            ),
            $node instanceof New_ => $this->callErrors(
                $node,
                $caller,
                $this->resolveMethod($node->class, '__construct', $scope),
                $scope,
            ),
            default => [],
        };
    }

    private function resolveFunction(FuncCall $funcCall, Scope $scope): FunctionReflection|null
    {
        if (! $funcCall->name instanceof Name) {
            return null;
        }

        if (! $this->reflectionProvider->hasFunction($funcCall->name, $scope)) {
            return null;
        }

        return $this->reflectionProvider->getFunction($funcCall->name, $scope);
    }

    private function resolveInstanceMethod(
        MethodCall|NullsafeMethodCall $callLike,
        Scope $scope,
    ): ExtendedMethodReflection|null {
        if (! $callLike->name instanceof Identifier) {
            return null;
        }

        return $scope->getMethodReflection($scope->getType($callLike->var), $callLike->name->toString());
    }

    private function resolveMethod(Node $class, string $methodName, Scope $scope): ExtendedMethodReflection|null
    {
        if (! $class instanceof Name) {
            return null;
        }

        $className = $scope->resolveName($class);

        if (! $this->reflectionProvider->hasClass($className)) {
            return null;
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        if (! $classReflection->hasMethod($methodName)) {
            return null;
        }

        return $classReflection->getMethod($methodName, $scope);
    }

    private function resolveStaticMethod(StaticCall $staticCall, Scope $scope): ExtendedMethodReflection|null
    {
        if (! $staticCall->name instanceof Identifier) {
            return null;
        }

        return $this->resolveMethod($staticCall->class, $staticCall->name->toString(), $scope);
    }

    /**
     * The callee parameters the argument lands in, keyed by name, so a callee
     * with several signatures reports each parameter once. Only a built-in
     * has several, and its marks are looked up by name, so every signature
     * gives the same answer.
     *
     * @return array<string, array{ExtendedParameterReflection, bool}>
     */
    private function targetParameters(
        ExtendedMethodReflection|FunctionReflection $callee,
        Arg $arg,
        int $position,
    ): array {
        $targets = [];

        foreach ($callee->getVariants() as $extendedParametersAcceptor) {
            $parameters = $this->parametersFor($extendedParametersAcceptor->getParameters(), $arg, $position);

            foreach ($parameters as $parameter) {
                $targets[$parameter->getName()] = [$parameter, $this->isSensitive($callee, $parameter)];
            }
        }

        return $targets;
    }

    /** @param array<string, array{ExtendedParameterReflection, bool}> $targets */
    private function unmarkedForwardingError(
        ExtendedMethodReflection|FunctionReflection $caller,
        ExtendedParameterReflection $callerParameter,
        ExtendedMethodReflection|FunctionReflection $callee,
        array $targets,
    ): IdentifierRuleError|null {
        foreach ($targets as [$calleeParameter, $sensitive]) {
            if (! $sensitive) {
                continue;
            }

            return RuleErrorBuilder::message(sprintf(
                'Parameter $%s of %s is passed to the sensitive parameter $%s of %s'
                . ' and must be marked #[\SensitiveParameter].',
                $callerParameter->getName(),
                $this->describe($caller),
                $calleeParameter->getName(),
                $this->describe($callee),
            ))->identifier(self::IDENTIFIER)->build();
        }

        return null;
    }
}
