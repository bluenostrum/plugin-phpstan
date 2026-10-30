<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoNoopResourceCloseRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoNoopResourceCloseRule> */
#[CoversClass(NoNoopResourceCloseRule::class)]
final class NoNoopResourceCloseRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoNoopResourceCloseRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('Forbids noop resource close')]
    public function testForbidsNoopResourceClose(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoopResourceCloseClass.php'], [
            [
                'Use of curl_close() is not allowed. Remove the call and let the object be destroyed automatically.',
                13,
            ],
        ]);
    }
}
