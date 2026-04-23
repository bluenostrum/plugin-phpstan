<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoLegacyRandRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoLegacyRandRule> */
final class NoLegacyRandRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoLegacyRandRule();
    }

    public function testForbidsLegacyRand(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/LegacyRandClass.php'], [
            [
                'Use of rand() is not allowed. Use random_int() or random_bytes() instead.',
                11,
            ],
            [
                'Use of mt_rand() is not allowed. Use random_int() or random_bytes() instead.',
                16,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
