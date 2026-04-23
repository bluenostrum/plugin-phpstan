<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoStaticPropertyRule;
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
                "Static property '\$counter' in class 'bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock\StaticPropertyClass' is not allowed. Avoid mutable shared state.",
                7,
            ],
        ]);
    }

    public function testAllowsInstanceProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NoStaticPropertyClass.php'], []);
    }
}
