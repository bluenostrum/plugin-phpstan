<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ProtectedPropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ProtectedPropertyRule> */
final class ProtectedPropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ProtectedPropertyRule('test.protected');
    }

    public function testPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/PublicPropertyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\PublicPropertyClass' property '\$publicProp' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    public function testMixedVisibilityReportsAllPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/MixedVisibilityForProtectedRule.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\MixedVisibilityForProtectedRule' property '\$publicPropOne' is public but must be protected or private.",
                7,
            ],
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\MixedVisibilityForProtectedRule' property '\$publicPropTwo' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    public function testValidProtectedClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/ProtectedOnlyClass.php'], []);
    }

    public function testIgnoresInheritedProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/InheritedPublicPropertyChild.php'], []);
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
