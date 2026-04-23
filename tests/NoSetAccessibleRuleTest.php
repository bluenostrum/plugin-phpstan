<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoSetAccessibleRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSetAccessibleRule> */
final class NoSetAccessibleRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSetAccessibleRule();
    }

    public function testForbidsSetAccessible(): void
    {
        $this->analyse([__DIR__ . '/../data/Reflection/SetAccessibleClass.php'], [
            [
                'Call to setAccessible() is not allowed. It is a no-op since PHP 8.1. Remove the call.',
                14,
            ],
        ]);
    }

    public function testAllowsNormalReflection(): void
    {
        $this->analyse([__DIR__ . '/../data/Reflection/ValidReflectionClass.php'], []);
    }
}
