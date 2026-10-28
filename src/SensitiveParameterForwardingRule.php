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
use function array_values;
use function is_string;
use function sprintf;

/**
 * Requires a parameter passed as is into a #[\SensitiveParameter] parameter
 * to be marked too: PHP redacts a trace argument per frame, so an unmarked
 * caller still exposes the value in every trace that runs through it.
 *
 * Only a parameter variable passed directly is followed; a copy, an element
 * or a value derived from it is not. A closure's own parameters are skipped.
 * PHPStan describes built-in callees without attributes, so their marks are
 * looked up in BuiltInSensitiveParameters by declaring function or method.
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

            if (
                ! $callerParameter instanceof ParameterReflection
                || $this->sensitiveParameterMarker->isMarked($callerParameter)
            ) {
                continue;
            }

            $calleeParameter = $this->sensitiveTarget($callee, $arg, $position);

            if (! $calleeParameter instanceof ParameterReflection) {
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

    /** A callee with several signatures counts as sensitive when any of them marks the parameter. */
    private function sensitiveTarget(
        ExtendedMethodReflection|FunctionReflection $callee,
        Arg $arg,
        int $position,
    ): ParameterReflection|null {
        foreach ($callee->getVariants() as $extendedParametersAcceptor) {
            $parameter = $this->parameterFor($extendedParametersAcceptor->getParameters(), $arg, $position);

            if (! $parameter instanceof ParameterReflection) {
                continue;
            }

            if ($this->isSensitive($callee, $parameter)) {
                return $parameter;
            }
        }

        return null;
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

    /** @param list<ParameterReflection> $parameters */
    private function parameterFor(array $parameters, Arg $arg, int $position): ParameterReflection|null
    {
        if ($arg->name instanceof Identifier) {
            foreach ($parameters as $parameter) {
                if ($parameter->getName() === $arg->name->toString()) {
                    return $parameter;
                }
            }

            return null;
        }

        if (array_key_exists($position, $parameters)) {
            return $parameters[$position];
        }

        $last = array_key_last($parameters);

        if ($last === null || ! $parameters[$last]->isVariadic()) {
            return null;
        }

        return $parameters[$last];
    }

    private function describe(ExtendedMethodReflection|FunctionReflection $reflection): string
    {
        if ($reflection instanceof ExtendedMethodReflection) {
            return sprintf('%s::%s()', $reflection->getDeclaringClass()->getDisplayName(), $reflection->getName());
        }

        return sprintf('%s()', $reflection->getName());
    }
}
