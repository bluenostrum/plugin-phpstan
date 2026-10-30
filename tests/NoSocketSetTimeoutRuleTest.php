<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSocketSetTimeoutRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoSocketSetTimeoutRule> */
#[CoversClass(NoSocketSetTimeoutRule::class)]
final class NoSocketSetTimeoutRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSocketSetTimeoutRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('socket_set_timeout() is reported')]
    public function testForbidsSocketSetTimeout(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/SocketSetTimeoutClass.php'], [
            [
                'Use of socket_set_timeout() is deprecated. Use stream_set_timeout() instead.',
                12,
            ],
        ]);
    }
}
