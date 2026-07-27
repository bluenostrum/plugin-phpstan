<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPUnit\Framework\Assert;

use function in_array;
use function sprintf;
use function str_starts_with;

/** @implements Rule<CallLike> */
final readonly class NoInheritedAssertCallRule implements Rule
{
    private const string ASSERT_CLASS = Assert::class;

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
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
        if ($node instanceof MethodCall) {
            return $this->checkMethodCall($node, $scope);
        }

        if ($node instanceof StaticCall) {
            return $this->checkStaticCall($node, $scope);
        }

        return [];
    }

    /** @return list<IdentifierRuleError> */
    private function checkMethodCall(MethodCall $methodCall, Scope $scope): array
    {
        $methodName = $this->assertMethodName($methodCall->name);

        if ($methodName === null) {
            return [];
        }

        $methodReflection = $scope->getMethodReflection(
            $scope->getType($methodCall->var),
            $methodName,
        );

        if (! $methodReflection instanceof ExtendedMethodReflection) {
            return [];
        }

        if ($methodReflection->getDeclaringClass()->getName() !== self::ASSERT_CLASS) {
            return [];
        }

        return $this->buildError($methodName);
    }

    /** @return list<IdentifierRuleError> */
    private function checkStaticCall(StaticCall $staticCall, Scope $scope): array
    {
        $methodName = $this->assertMethodName($staticCall->name);

        if ($methodName === null) {
            return [];
        }

        $calledOnClass = $this->resolveCalledOnClass($staticCall->class, $scope);

        if (! $calledOnClass instanceof ClassReflection) {
            return [];
        }

        if ($calledOnClass->getName() === self::ASSERT_CLASS) {
            return [];
        }

        if (! $calledOnClass->hasMethod($methodName)) {
            return [];
        }

        $classReflection = $calledOnClass->getMethod($methodName, $scope)->getDeclaringClass();

        if ($classReflection->getName() !== self::ASSERT_CLASS) {
            return [];
        }

        return $this->buildError($methodName);
    }

    private function resolveCalledOnClass(Node $class, Scope $scope): ClassReflection|null
    {
        if (! $class instanceof Name) {
            return null;
        }

        $lowerName = $class->toLowerString();

        if ($lowerName === 'parent') {
            $currentClass = $scope->getClassReflection();

            return $currentClass instanceof ClassReflection
                ? $currentClass->getParentClass()
                : null;
        }

        if (in_array($lowerName, ['self', 'static'], true)) {
            return $scope->getClassReflection();
        }

        $className = $scope->resolveName($class);

        return $this->reflectionProvider->hasClass($className)
            ? $this->reflectionProvider->getClass($className)
            : null;
    }

    private function assertMethodName(Node $name): string|null
    {
        if (! $name instanceof Identifier) {
            return null;
        }

        $methodName = $name->toString();

        return str_starts_with($methodName, 'assert') ? $methodName : null;
    }

    /** @return list<IdentifierRuleError> */
    private function buildError(string $methodName): array
    {
        return [
            RuleErrorBuilder::message(sprintf(
                'Use ' . Assert::class . '::%1$s()'
                . ' — never call %1$s() via $this->, self::, static::, or parent::.',
                $methodName,
            ))->identifier('bluenostrum.test.inheritedAssertCall')->build(),
        ];
    }
}
