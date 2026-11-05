<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\ObjectWithoutClassType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_any;

/** @implements Rule<FuncCall> */
final readonly class NoAssertInstanceofNarrowingRule implements Rule
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    private function isProperAncestor(string $ancestorClass, string $childClass): bool
    {
        if (! $this->reflectionProvider->hasClass($childClass)) {
            return false;
        }

        if (! $this->reflectionProvider->hasClass($ancestorClass)) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($childClass);

        $ancestorReflection = $this->reflectionProvider->getClass($ancestorClass);

        return $classReflection->isSubclassOfClass($ancestorReflection);
    }

    private function narrows(Type $exprType, string $targetClassName): bool
    {
        $objectClassNames = $exprType->getObjectClassNames();

        if ($objectClassNames === []) {
            return $this->reflectionProvider->hasClass($targetClassName)
                && $exprType->isSuperTypeOf(new ObjectType($targetClassName))->yes();
        }

        return array_any(
            $objectClassNames,
            fn (string $objectClassName): bool => $this->isProperAncestor($objectClassName, $targetClassName),
        );
    }

    /**
     * @param FuncCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        if ($node->name->toLowerString() !== 'assert') {
            return [];
        }

        $firstArg = $node->getArgs()[0]->value ?? null;

        if (! $firstArg instanceof Instanceof_) {
            return [];
        }

        if (! $firstArg->class instanceof Name) {
            return [];
        }

        $targetClassName = $scope->resolveName($firstArg->class);

        $objectType = TypeCombinator::intersect($scope->getType($firstArg->expr), new ObjectWithoutClassType());

        if (! $this->narrows($objectType, $targetClassName)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Do not use assert() to narrow a polymorphic value'
                . ' to a concrete subtype; use Assert::isInstanceOf()'
                . ' instead — assert() may be disabled in production.',
            )->identifier('bluenostrum.assert.instanceofNarrowing')->build(),
        ];
    }
}
