<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoCallUserFuncRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoCallUserFuncRule> */
final class NoCallUserFuncRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCallUserFuncRule();
    }

    public function testForbidsCallUserFunc(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/CallUserFuncClass.php'], [
            [
                'Use of call_user_func() is not allowed. Use first-class callables instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
