<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Test;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function array_all;
use function sprintf;
use function str_starts_with;
use function strtolower;
use function trim;

/**
 * Requires every PHPUnit test method to declare #[TestDox] with a sentence.
 *
 * A test method is a public, non-abstract method of a TestCase subclass whose
 * name starts with `test` or which carries #[Test]. Abstract test cases are
 * checked too: shared bases hold most of a suite's tests. A class-level
 * #[TestDox] only sets the report prefix and does not satisfy the requirement.
 *
 * The sentence must be a non-empty string: a literal, or any expression PHPStan
 * resolves to constant strings none of which is blank. Nothing else about its
 * wording is enforced.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class RequiredTestDoxRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.test.testDox';

    /** Anchors on the signature line, not on the attribute group that opens the method node. */
    private function error(string $message, ClassMethod $classMethod): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier(self::IDENTIFIER)
            ->line($classMethod->name->getStartLine())
            ->build();
    }

    /** @param class-string $attributeClass */
    private function findAttribute(ClassMethod $classMethod, string $attributeClass, Scope $scope): Attribute|null
    {
        $wanted = strtolower($attributeClass);

        foreach ($classMethod->attrGroups as $attributeGroup) {
            foreach ($attributeGroup->attrs as $attribute) {
                if (strtolower($scope->resolveName($attribute->name)) === $wanted) {
                    return $attribute;
                }
            }
        }

        return null;
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    private function hasNonEmptySentence(Attribute $attribute, Scope $scope): bool
    {
        if ($attribute->args === []) {
            return false;
        }

        $constantStrings = $scope->getType($attribute->args[0]->value)->getConstantStrings();

        if ($constantStrings === []) {
            return false;
        }

        return array_all(
            $constantStrings,
            static fn (ConstantStringType $constantStringType): bool => trim($constantStringType->getValue()) !== '',
        );
    }

    private function isTestMethod(ClassMethod $classMethod, Scope $scope): bool
    {
        if (! $classMethod->isPublic() || $classMethod->isAbstract()) {
            return false;
        }

        if (str_starts_with($classMethod->name->toString(), 'test')) {
            return true;
        }

        return $this->findAttribute($classMethod, Test::class, $scope) instanceof Attribute;
    }

    /**
     * @param InClassMethodNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if (! $classReflection instanceof ClassReflection || ! $classReflection->is(TestCase::class)) {
            return [];
        }

        $classMethod = $node->getOriginalNode();

        if (! $this->isTestMethod($classMethod, $scope)) {
            return [];
        }

        $methodName = $classMethod->name->toString();

        $testDox = $this->findAttribute($classMethod, TestDox::class, $scope);

        if (! $testDox instanceof Attribute) {
            return [
                $this->error(
                    sprintf(
                        'Test method %s() must declare #[TestDox] with a sentence describing the scenario.',
                        $methodName,
                    ),
                    $classMethod,
                ),
            ];
        }

        if ($this->hasNonEmptySentence($testDox, $scope)) {
            return [];
        }

        return [
            $this->error(
                sprintf(
                    '#[TestDox] on %s() must carry a non-empty sentence describing the scenario.',
                    $methodName,
                ),
                $classMethod,
            ),
        ];
    }
}
