<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSleepRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoSleepRule> */
#[CoversClass(NoSleepRule::class)]
final class NoSleepRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSleepRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('sleep() is reported')]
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
}
