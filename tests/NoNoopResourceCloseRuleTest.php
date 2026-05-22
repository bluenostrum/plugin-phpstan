<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoNoopResourceCloseRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoNoopResourceCloseRule> */
final class NoNoopResourceCloseRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoNoopResourceCloseRule();
    }

    public function testForbidsNoopResourceClose(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoopResourceCloseClass.php'], [
            [
                'Use of curl_close() is not allowed. Remove the call and let the object be destroyed automatically.',
                13,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
