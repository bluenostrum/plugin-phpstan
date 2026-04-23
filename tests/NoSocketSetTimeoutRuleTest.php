<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoSocketSetTimeoutRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSocketSetTimeoutRule> */
final class NoSocketSetTimeoutRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSocketSetTimeoutRule();
    }

    public function testForbidsSocketSetTimeout(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/SocketSetTimeoutClass.php'], [
            [
                'Use of socket_set_timeout() is deprecated. Use stream_set_timeout() instead.',
                12,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
