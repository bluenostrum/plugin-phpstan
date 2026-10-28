<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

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
use function array_values;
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
 * @implements Rule<CallLike>
 */
final readonly class SensitiveParameterForwardingRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.security.sensitiveParameterForwarded';

    private SensitiveParameterMarker $sensitiveParameterMarker;

    private BuiltInSensitiveParameters $builtInSensitiveParameters;

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
        $this->sensitiveParameterMarker   = new SensitiveParameterMarker();
        $this->builtInSensitiveParameters = new BuiltInSensitiveParameters();
    }

    #[Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @param CallLike $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $caller = $scope->getFunction();

        if (! $caller instanceof PhpFunctionFromParserNodeReflection || $node->isFirstClassCallable()) {
            return [];
        }

        $callee = $this->resolveCallee($node, $scope);

        if ($callee === null) {
            return [];
        }

        $errors = [];

        foreach (array_values($node->getArgs()) as $position => $arg) {
            $callerParameter = $this->forwardedParameter($arg, $caller, $scope);

            if (! $callerParameter instanceof ParameterReflection) {
                continue;
            }

            $targets = $this->targetParameters($callee, $arg, $position);

            if (! $this->sensitiveParameterMarker->isMarked($callerParameter)) {
                foreach ($targets as [$calleeParameter, $sensitive]) {
                    if (! $sensitive) {
                        continue;
                    }

                    $errors[] = RuleErrorBuilder::message(sprintf(
                        'Parameter $%s of %s is passed to the sensitive parameter $%s of %s'
                        . ' and must be marked #[\SensitiveParameter].',
                        $callerParameter->getName(),
                        $this->describe($caller),
                        $calleeParameter->getName(),
                        $this->describe($callee),
                    ))->identifier(self::IDENTIFIER)->build();

                    break;
                }

                continue;
            }

            if ($this->isOutOfReach($callee)) {
                continue;
            }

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
        }

        return $errors;
    }

    private function resolveCallee(CallLike $callLike, Scope $scope): ExtendedMethodReflection|FunctionReflection|null
    {
        if ($callLike instanceof FuncCall) {
            if (! $callLike->name instanceof Name) {
                return null;
            }

            if (! $this->reflectionProvider->hasFunction($callLike->name, $scope)) {
                return null;
            }

            return $this->reflectionProvider->getFunction($callLike->name, $scope);
        }

        if ($callLike instanceof MethodCall || $callLike instanceof NullsafeMethodCall) {
            if (! $callLike->name instanceof Identifier) {
                return null;
            }

            return $scope->getMethodReflection($scope->getType($callLike->var), $callLike->name->toString());
        }

        if ($callLike instanceof StaticCall) {
            if (! $callLike->name instanceof Identifier) {
                return null;
            }

            return $this->resolveMethod($callLike->class, $callLike->name->toString(), $scope);
        }

        if ($callLike instanceof New_) {
            return $this->resolveMethod($callLike->class, '__construct', $scope);
        }

        return null;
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

    private function forwardedParameter(
        Arg $arg,
        ExtendedMethodReflection|FunctionReflection $caller,
        Scope $scope,
    ): ParameterReflection|null {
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

    /**
     * The callee parameters the argument lands in, keyed by name; a callee
     * with several signatures counts a parameter as sensitive when any of
     * them marks it.
     *
     * @return array<string, array{ParameterReflection, bool}>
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
                $name      = $parameter->getName();
                $sensitive = $this->isSensitive($callee, $parameter)
                    || (array_key_exists($name, $targets) && $targets[$name][1]);

                $targets[$name] = [$parameter, $sensitive];
            }
        }

        return $targets;
    }

    /** Built-in and vendor/ parameters cannot be marked by the application. */
    private function isOutOfReach(ExtendedMethodReflection|FunctionReflection $callee): bool
    {
        if ($callee instanceof FunctionReflection) {
            $isBuiltin = $callee->isBuiltin();
            $fileName  = $callee->getFileName();
        } else {
            $declaringClass = $callee->getDeclaringClass();
            $isBuiltin      = $declaringClass->isBuiltin();
            $fileName       = $declaringClass->getFileName();
        }

        return $isBuiltin || ($fileName !== null && str_contains($fileName, '/vendor/'));
    }

    private function isSensitive(
        ExtendedMethodReflection|FunctionReflection $callee,
        ParameterReflection $parameter,
    ): bool {
        if ($this->sensitiveParameterMarker->isMarked($parameter)) {
            return true;
        }

        if ($callee instanceof FunctionReflection) {
            return $callee->isBuiltin()
                && $this->builtInSensitiveParameters->isSensitive($callee->getName(), $parameter->getName());
        }

        $declaringClass = $callee->getDeclaringClass();

        return $declaringClass->isBuiltin()
            && $this->builtInSensitiveParameters->isSensitive(
                $declaringClass->getName() . '::' . $callee->getName(),
                $parameter->getName(),
            );
    }

    /**
     * @param list<ParameterReflection> $parameters
     *
     * @return list<ParameterReflection>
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

    private function describe(ExtendedMethodReflection|FunctionReflection $reflection): string
    {
        if ($reflection instanceof ExtendedMethodReflection) {
            return sprintf('%s::%s()', $reflection->getDeclaringClass()->getDisplayName(), $reflection->getName());
        }

        return sprintf('%s()', $reflection->getName());
    }
}
