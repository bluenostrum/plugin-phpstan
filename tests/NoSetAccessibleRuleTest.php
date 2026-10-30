<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSetAccessibleRule;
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

    #[TestDox('Allows normal reflection')]
    public function testAllowsNormalReflection(): void
    {
        $this->analyse([__DIR__ . '/../data/Reflection/ValidReflectionClass.php'], []);
    }

    #[TestDox('setAccessible() is reported')]
    public function testForbidsSetAccessible(): void
    {
        $this->analyse([__DIR__ . '/../data/Reflection/SetAccessibleClass.php'], [
            [
                'Call to setAccessible() is not allowed. It is a no-op since PHP 8.1. Remove the call.',
                14,
            ],
        ]);
    }
}
