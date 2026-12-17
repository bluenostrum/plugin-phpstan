<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\PrivatePropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<PrivatePropertyRule> */
#[CoversClass(PrivatePropertyRule::class)]
final class PrivatePropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new PrivatePropertyRule('test.private');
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

    #[TestDox('Mixed visibility reports all non-private properties')]
    public function testMixedVisibilityReportsAllNonPrivateProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/MixedVisibilityClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\MixedVisibilityClass' property "
                    . "'\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\MixedVisibilityClass' property "
                    . "'\$protectedProp' is protected but must be private.",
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
                    . "'\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\PublicPropertyClass' property "
                    . "'\$protectedProp' is protected but must be private.",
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
                    . "property '\$ownProp' is public but must be private.",
                7,
            ],
        ]);
    }

    #[TestDox('Trait ignored')]
    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('A class with only private properties passes')]
    public function testValidPrivateClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/PrivateOnlyClass.php'], []);
    }
}
