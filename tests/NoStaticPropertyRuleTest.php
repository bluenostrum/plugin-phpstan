<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoStaticPropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoStaticPropertyRule> */
final class NoStaticPropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoStaticPropertyRule();
    }

    public function testForbidsStaticProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/StaticPropertyClass.php'], [
            [
                "Static property '\$counter' in class 'Bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock\StaticPropertyClass' is not allowed. Avoid mutable shared state.",
                7,
            ],
        ]);
    }

    public function testIgnoresInheritedStaticProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/InheritedStaticPropertyChild.php'], []);
    }

    public function testAllowsInstanceProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NoStaticPropertyClass.php'], []);
    }
}
