<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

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
use function array_map;
use function array_merge;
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
    private const string IDENTIFIER = 'bluenostrum.exception.unchainedCause';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return Catch_::class;
    }

    /**
     * @param Catch_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $variableName = $node->var instanceof Variable && is_string($node->var->name) ? $node->var->name : null;
        $errors       = [];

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
     * @return list<CallLike>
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

        if (! $expr instanceof CallLike || $expr->isFirstClassCallable()) {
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

    private function resolveCallee(CallLike $callLike, Scope $scope): ExtendedMethodReflection|null
    {
        if ($callLike instanceof New_) {
            return $this->resolveMethod($callLike->class, '__construct', $scope);
        }

        if ($callLike instanceof StaticCall && $callLike->name instanceof Identifier) {
            return $this->resolveMethod($callLike->class, $callLike->name->toString(), $scope);
        }

        if (
            ($callLike instanceof MethodCall || $callLike instanceof NullsafeMethodCall)
            && $callLike->name instanceof Identifier
        ) {
            return $scope->getMethodReflection($scope->getType($callLike->var), $callLike->name->toString());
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

    private function receives(CallLike $callLike, string $variableName): bool
    {
        return array_any(
            $callLike->getArgs(),
            static fn (Arg $arg): bool => $arg->value instanceof Variable && $arg->value->name === $variableName,
        );
    }

    private function message(Catch_ $catch, string|null $variableName, CallLike $callLike, Scope $scope): string
    {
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
            implode('|', array_map($scope->resolveName(...), $catch->types)),
            $this->describe($callLike, $scope),
        );
    }

    private function describe(CallLike $callLike, Scope $scope): string
    {
        if ($callLike instanceof New_ && $callLike->class instanceof Name) {
            return sprintf('new %s()', $scope->resolveName($callLike->class));
        }

        if (
            $callLike instanceof StaticCall
            && $callLike->class instanceof Name
            && $callLike->name instanceof Identifier
        ) {
            return sprintf('%s::%s()', $scope->resolveName($callLike->class), $callLike->name->toString());
        }

        if (
            ($callLike instanceof MethodCall || $callLike instanceof NullsafeMethodCall)
            && $callLike->name instanceof Identifier
        ) {
            return sprintf('%s()', $callLike->name->toString());
        }

        if ($callLike instanceof FuncCall && $callLike->name instanceof Name) {
            return sprintf(
                '%s()',
                $this->reflectionProvider->resolveFunctionName($callLike->name, $scope) ?? $callLike->name->toString(),
            );
        }

        return 'the thrown expression';
    }
}
