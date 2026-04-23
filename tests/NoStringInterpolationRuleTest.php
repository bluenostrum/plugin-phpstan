<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoStringInterpolationRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoStringInterpolationRule> */
final class NoStringInterpolationRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoStringInterpolationRule();
    }

    public function testForbidsStringInterpolation(): void
    {
        $this->analyse([__DIR__ . '/../data/StringInterpolation/InterpolatedStringClass.php'], [
            [
                'String interpolation is not allowed. Use sprintf() instead.',
                11,
            ],
            [
                'String interpolation is not allowed. Use sprintf() instead.',
                16,
            ],
            [
                'String interpolation is not allowed. Use sprintf() instead.',
                21,
            ],
        ]);
    }

    public function testAllowsValidStrings(): void
    {
        $this->analyse([__DIR__ . '/../data/StringInterpolation/ValidStringClass.php'], []);
    }
}
