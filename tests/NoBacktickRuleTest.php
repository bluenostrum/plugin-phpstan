<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoBacktickRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoBacktickRule> */
final class NoBacktickRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoBacktickRule();
    }

    public function testForbidsBacktick(): void
    {
        $this->analyse([__DIR__ . '/../data/BacktickClass.php'], [
            [
                'Use of backtick shell execution is not allowed. Use Process component instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
