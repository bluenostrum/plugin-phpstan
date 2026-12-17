<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\RequiredAttributeRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\RequiredAttribute\PolicyAttribute;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<RequiredAttributeRule> */
#[CoversClass(RequiredAttributeRule::class)]
final class RequiredAttributeRuleTest extends RuleTestCase
{
    private const string MESSAGE = 'Declare the #[PolicyAttribute] attribute.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredAttributeRule(
            attributeClass: PolicyAttribute::class,
            identifier: 'test.requiredAttribute',
            message: self::MESSAGE,
            excludePatterns: ['/\\\\Excluded\\\\/'],
        );
    }

    #[TestDox('Concrete classes without the attribute are flagged')]
    public function testConcreteClassesWithoutTheAttributeAreFlagged(): void
    {
        // Annotated, abstract, interface and trait declarations stay silent;
        // a different attribute does not satisfy the requirement.
        $this->analyse(
            [__DIR__ . '/../Fixture/RequiredAttribute/RequiredAttributeFixture.php'],
            [
                [self::MESSAGE, 16],
                [self::MESSAGE, 36],
                [self::MESSAGE, 41],
            ],
        );
    }

    #[TestDox('Excluded namespaces are exempt')]
    public function testExcludedNamespacesAreExempt(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/RequiredAttribute/Excluded/LegacyService.php'],
            [],
        );
    }

    #[TestDox('Miscased attribute references resolve to their canonical class')]
    public function testMiscasedAttributeReferencesResolveToTheirCanonicalClass(): void
    {
        // A miscased reference to the required attribute satisfies it; a
        // miscased or unresolvable reference to anything else does not.
        $this->analyse(
            [__DIR__ . '/../Fixture/RequiredAttribute/MiscasedAttributeFixture.php'],
            [
                [self::MESSAGE, 20],
                [self::MESSAGE, 26],
            ],
        );
    }
}
