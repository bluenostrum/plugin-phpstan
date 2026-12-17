<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoStaticPropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoStaticPropertyRule> */
#[CoversClass(NoStaticPropertyRule::class)]
final class NoStaticPropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoStaticPropertyRule();
    }

    #[TestDox('Allows instance properties')]
    public function testAllowsInstanceProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/NoStaticPropertyClass.php'], []);
    }

    #[TestDox('Reports every static property declared after an instance property')]
    public function testForbidsEveryStaticPropertyAfterInstanceProperty(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/MixedStaticPropertyClass.php'], [
            [
                "Static property '\$first' in class "
                    . "'Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock\MixedStaticPropertyClass' is not allowed. "
                    . 'Avoid mutable shared state.',
                7,
            ],
            [
                "Static property '\$second' in class "
                    . "'Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock\MixedStaticPropertyClass' is not allowed. "
                    . 'Avoid mutable shared state.',
                7,
            ],
        ]);
    }

    #[TestDox('Forbids static properties')]
    public function testForbidsStaticProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/StaticPropertyClass.php'], [
            [
                "Static property '\$counter' in class "
                    . "'Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock\StaticPropertyClass' is not allowed. "
                    . 'Avoid mutable shared state.',
                7,
            ],
        ]);
    }

    #[TestDox('Ignores inherited static properties')]
    public function testIgnoresInheritedStaticProperties(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/InheritedStaticPropertyChild.php'], []);
    }
}
