<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\RequiredAttributeRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\RequiredAttribute\PolicyAttribute;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<RequiredAttributeRule> */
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

    public function testConcreteClassesWithoutTheAttributeAreFlagged(): void
    {
        // Annotated, abstract, interface and trait declarations stay silent;
        // a different attribute does not satisfy the requirement.
        $this->analyse(
            [__DIR__ . '/../data/RequiredAttribute/RequiredAttributeFixture.php'],
            [
                [self::MESSAGE, 16],
                [self::MESSAGE, 36],
                [self::MESSAGE, 41],
            ],
        );
    }

    public function testMiscasedAttributeReferencesResolveToTheirCanonicalClass(): void
    {
        // A miscased reference to the required attribute satisfies it; a
        // miscased or unresolvable reference to anything else does not.
        $this->analyse(
            [__DIR__ . '/../data/RequiredAttribute/MiscasedAttributeFixture.php'],
            [
                [self::MESSAGE, 20],
                [self::MESSAGE, 26],
            ],
        );
    }

    public function testExcludedNamespacesAreExempt(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/RequiredAttribute/Excluded/LegacyService.php'],
            [],
        );
    }
}
