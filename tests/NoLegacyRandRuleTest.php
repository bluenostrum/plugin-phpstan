<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoLegacyRandRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoLegacyRandRule> */
#[CoversClass(NoLegacyRandRule::class)]
final class NoLegacyRandRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoLegacyRandRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('Forbids legacy rand')]
    public function testForbidsLegacyRand(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/LegacyRandClass.php'], [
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
}
