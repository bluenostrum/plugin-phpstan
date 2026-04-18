<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\PrivatePropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<PrivatePropertyRule> */
final class PrivatePropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new PrivatePropertyRule('test.private');
    }

    public function testPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/PublicPropertyClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\PublicPropertyClass' property '\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\PublicPropertyClass' property '\$protectedProp' is protected but must be private.",
                7,
            ],
        ]);
    }

    public function testMixedVisibilityReportsAllNonPrivateProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/MixedVisibilityClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\MixedVisibilityClass' property '\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\MixedVisibilityClass' property '\$protectedProp' is protected but must be private.",
                7,
            ],
        ]);
    }

    public function testValidPrivateClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/PrivateOnlyClass.php'], []);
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
