<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoStringInterpolationRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoStringInterpolationRule> */
#[CoversClass(NoStringInterpolationRule::class)]
final class NoStringInterpolationRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoStringInterpolationRule();
    }

    #[TestDox('Allows valid strings')]
    public function testAllowsValidStrings(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/StringInterpolation/ValidStringClass.php'], []);
    }

    #[TestDox('Forbids string interpolation')]
    public function testForbidsStringInterpolation(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/StringInterpolation/InterpolatedStringClass.php'], [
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
}
