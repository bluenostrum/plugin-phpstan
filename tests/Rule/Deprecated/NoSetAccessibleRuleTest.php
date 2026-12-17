<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Deprecated;

use Bluenostrum\PhpStan\Rule\Deprecated\NoSetAccessibleRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoSetAccessibleRule> */
#[CoversClass(NoSetAccessibleRule::class)]
final class NoSetAccessibleRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSetAccessibleRule();
    }

    #[TestDox('Allows normal reflection, and setAccessible() of another class')]
    public function testAllowsNormalReflection(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Reflection/ValidReflectionClass.php'], []);
    }

    #[TestDox('setAccessible() is reported, on a union holding a reflection class too')]
    public function testForbidsSetAccessible(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Reflection/SetAccessibleClass.php'], [
            [
                'Call to setAccessible() is not allowed. It is a no-op since PHP 8.1. Remove the call.',
                15,
            ],
            [
                'Call to setAccessible() is not allowed. It is a no-op since PHP 8.1. Remove the call.',
                20,
            ],
        ]);
    }
}
