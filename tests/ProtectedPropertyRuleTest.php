<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ProtectedPropertyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ProtectedPropertyRule> */
final class ProtectedPropertyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ProtectedPropertyRule('test.protected');
    }

    public function testPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/PublicPropertyClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\PublicPropertyClass' property '\$publicProp' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    public function testMixedVisibilityReportsAllPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/MixedVisibilityForProtectedRule.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\MixedVisibilityForProtectedRule' property '\$publicPropOne' is public but must be protected or private.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\MixedVisibilityForProtectedRule' property '\$publicPropTwo' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    public function testValidProtectedClass(): void
    {
        $this->analyse([__DIR__ . '/../data/ProtectedOnlyClass.php'], []);
    }

    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
