<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\ProtectedPropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<ProtectedPropertyRule> */
#[CoversClass(ProtectedPropertyRule::class)]
final class ProtectedPropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ProtectedPropertyRule('test.protected');
    }

    #[TestDox('Ignores inherited properties')]
    public function testIgnoresInheritedProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/InheritedPublicPropertyChild.php'], []);
    }

    #[TestDox('Interface ignored')]
    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('An interface declaring a hooked property is ignored')]
    public function testInterfaceWithHookedPropertyIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/HookedPropertyInterface.php'], []);
    }

    #[TestDox('Mixed visibility reports all public properties')]
    public function testMixedVisibilityReportsAllPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/MixedVisibilityForProtectedRule.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\MixedVisibilityForProtectedRule' "
                    . "property '\$publicPropOne' is public but must be protected or private.",
                7,
            ],
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\MixedVisibilityForProtectedRule' "
                    . "property '\$publicPropTwo' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    #[TestDox('Public properties are reported')]
    public function testPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/PublicPropertyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\PublicPropertyClass' property "
                    . "'\$publicProp' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    #[TestDox('Reports own properties declared after inherited ones')]
    public function testReportsOwnPropertiesNextToInheritedOnes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/InheritedAndOwnPublicPropertyChild.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\InheritedAndOwnPublicPropertyChild' "
                    . "property '\$ownProp' is public but must be protected or private.",
                7,
            ],
        ]);
    }

    #[TestDox('Trait ignored')]
    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('A class with only protected properties passes')]
    public function testValidProtectedClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/ProtectedOnlyClass.php'], []);
    }
}
