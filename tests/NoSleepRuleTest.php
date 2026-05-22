<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSleepRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSleepRule> */
final class NoSleepRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSleepRule();
    }

    public function testForbidsSleep(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/SleepClass.php'], [
            [
                'Use of sleep() is not allowed.',
                11,
            ],
            [
                'Use of usleep() is not allowed.',
                16,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
