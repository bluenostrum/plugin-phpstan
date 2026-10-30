<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoNonCanonicalCastRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoNonCanonicalCastRule> */
#[CoversClass(NoNonCanonicalCastRule::class)]
final class NoNonCanonicalCastRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoNonCanonicalCastRule();
    }

    #[TestDox('Allows canonical casts')]
    public function testAllowsCanonicalCasts(): void
    {
        $this->analyse([__DIR__ . '/../data/Cast/CanonicalCastClass.php'], []);
    }

    #[TestDox('Forbids non-canonical casts')]
    public function testForbidsNonCanonicalCasts(): void
    {
        $this->analyse([__DIR__ . '/../data/Cast/NonCanonicalCastClass.php'], [
            [
                'Non-canonical cast (integer) is deprecated. Use (int) instead.',
                11,
            ],
            [
                'Non-canonical cast (boolean) is deprecated. Use (bool) instead.',
                16,
            ],
            [
                'Non-canonical cast (double) is deprecated. Use (float) instead.',
                21,
            ],
            [
                'Non-canonical cast (binary) is deprecated. Use (string) instead.',
                26,
            ],
        ]);
    }
}
