<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\NodeTraverser;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Throwable;

use function array_any;
use function array_merge;
use function assert;
use function implode;
use function is_string;
use function sprintf;
use function str_contains;

/**
 * Requires an exception thrown from a catch block to receive the caught
 * exception directly as an argument, so the cause reaches the log: a
 * constructor's previous parameter or a factory both count, rethrowing the
 * caught variable passes, and any other thrown variable is left alone.
 *
 * Throws nested in the catch's statements are checked, including ternary and
 * match branches; closures, functions, classes and nested catches are not.
 * A constructor or factory declared under vendor/ with no parameter that can
 * take a Throwable is exempt: it cannot be given the cause, while project code
 * can gain a parameter for it.
 *
 * @implements Rule<Catch_>
 */
final readonly class RequirePreviousExceptionPassRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.construct.unchainedCause';

    private const string UNDESCRIBED = 'the thrown expression';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    private function describe(FuncCall|MethodCall|New_|NullsafeMethodCall|StaticCall $callLike, Scope $scope): string
    {
        if ($callLike instanceof New_ || $callLike instanceof StaticCall) {
            return $this->describeClassCall($callLike, $scope);
        }

        if ($callLike instanceof MethodCall || $callLike instanceof NullsafeMethodCall) {
            return $this->describeMethodCall($callLike);
        }

        return $this->describeFunctionCall($callLike, $scope);
    }

    private function describeClassCall(New_|StaticCall $callLike, Scope $scope): string
    {
        if (! $callLike->class instanceof Name) {
            return self::UNDESCRIBED;
        }

        $className = $scope->resolveName($callLike->class);

        if ($callLike instanceof New_) {
            return sprintf('new %s()', $className);
        }

        if ($callLike->name instanceof Identifier) {
            return sprintf('%s::%s()', $className, $callLike->name->toString());
        }

        return self::UNDESCRIBED;
    }

    private function describeFunctionCall(FuncCall $funcCall, Scope $scope): string
    {
        if (! $funcCall->name instanceof Name) {
            return self::UNDESCRIBED;
        }

        return sprintf(
            '%s()',
            $this->reflectionProvider->resolveFunctionName($funcCall->name, $scope) ?? $funcCall->name->toString(),
        );
    }

    private function describeMethodCall(MethodCall|NullsafeMethodCall $callLike): string
    {
        if ($callLike->name instanceof Identifier) {
            return sprintf('%s()', $callLike->name->toString());
        }

        return self::UNDESCRIBED;
    }

    #[Override]
    public function getNodeType(): string
    {
        return Catch_::class;
    }

    private function isVendorCallWithoutCauseParameter(CallLike $callLike, Scope $scope): bool
    {
        $callee = $this->resolveCallee($callLike, $scope);

        if (! $callee instanceof ExtendedMethodReflection) {
            return false;
        }

        $fileName = $callee->getDeclaringClass()->getFileName();

        if ($fileName === null || ! str_contains($fileName, '/vendor/')) {
            return false;
        }

        $throwable = new ObjectType(Throwable::class);

        foreach ($callee->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                if (! $parameter->getType()->isSuperTypeOf($throwable)->no()) {
                    return false;
                }
            }
        }

        return true;
    }

    private function message(
        Catch_ $catch,
        string|null $variableName,
        FuncCall|MethodCall|New_|NullsafeMethodCall|StaticCall $callLike,
        Scope $scope,
    ): string {
        if ($variableName !== null) {
            return sprintf(
                'Exception $%s is not passed as previous to %s; pass it so the cause is not lost.',
                $variableName,
                $this->describe($callLike, $scope),
            );
        }

        return sprintf(
            'Caught %s is not passed as previous to %s; capture it in a variable and pass it'
            . ' so the cause is not lost.',
            implode('|', $catch->types),
            $this->describe($callLike, $scope),
        );
    }

    /**
     * @param Catch_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $variableName = $node->var instanceof Variable ? $node->var->name : null;

        $errors = [];

        assert($variableName === null || is_string($variableName));

        foreach ($this->throwsIn($node->stmts) as $throw) {
            foreach ($this->unchainedCalls($throw->expr, $variableName, $scope) as $callLike) {
                $errors[] = RuleErrorBuilder::message($this->message($node, $variableName, $callLike, $scope))
                    ->line($throw->getStartLine())
                    ->identifier(self::IDENTIFIER)
                    ->build();
            }
        }

        return $errors;
    }

    private function receives(CallLike $callLike, string $variableName): bool
    {
        return array_any(
            $callLike->getArgs(),
            static fn (Arg $arg): bool => $arg->value instanceof Variable && $arg->value->name === $variableName,
        );
    }

    private function resolveCallee(CallLike $callLike, Scope $scope): ExtendedMethodReflection|null
    {
        if ($callLike instanceof New_) {
            return $this->resolveMethod($callLike->class, '__construct', $scope);
        }

        if ($callLike instanceof StaticCall && $callLike->name instanceof Identifier) {
            return $this->resolveMethod($callLike->class, $callLike->name->toString(), $scope);
        }

        if ($callLike instanceof MethodCall || $callLike instanceof NullsafeMethodCall) {
            return $this->resolveInstanceMethod($callLike, $scope);
        }

        return null;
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

    /**
     * @param array<Node> $nodes
     *
     * @return list<Throw_>
     */
    private function throwsIn(array $nodes): array
    {
        $catchThrowCollector = new CatchThrowCollector();

        new NodeTraverser($catchThrowCollector)->traverse($nodes);

        return $catchThrowCollector->throws();
    }

    /**
     * The calls a throw may raise that do not receive the caught variable;
     * ternary and match branches are followed, anything else is not judged.
     *
     * @return list<FuncCall|MethodCall|New_|NullsafeMethodCall|StaticCall>
     */
    private function unchainedCalls(Expr $expr, string|null $variableName, Scope $scope): array
    {
        if ($expr instanceof Ternary) {
            return array_merge(
                $this->unchainedCalls($expr->if ?? $expr->cond, $variableName, $scope),
                $this->unchainedCalls($expr->else, $variableName, $scope),
            );
        }

        if ($expr instanceof Match_) {
            $calls = [];

            foreach ($expr->arms as $matchArm) {
                $calls = array_merge($calls, $this->unchainedCalls($matchArm->body, $variableName, $scope));
            }

            return $calls;
        }

        if (
            ! ($expr instanceof FuncCall || $expr instanceof MethodCall || $expr instanceof New_
                || $expr instanceof NullsafeMethodCall || $expr instanceof StaticCall)
            || $expr->isFirstClassCallable()
        ) {
            return [];
        }

        if ($variableName !== null && $this->receives($expr, $variableName)) {
            return [];
        }

        if ($this->isVendorCallWithoutCauseParameter($expr, $scope)) {
            return [];
        }

        return [$expr];
    }
}
