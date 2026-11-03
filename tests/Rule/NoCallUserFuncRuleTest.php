<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoCallUserFuncRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoCallUserFuncRule> */
#[CoversClass(NoCallUserFuncRule::class)]
final class NoCallUserFuncRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCallUserFuncRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('call_user_func() is reported')]
    public function testForbidsCallUserFunc(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/CallUserFuncClass.php'], [
            [
                'Use of call_user_func() is not allowed. Use first-class callables instead.',
                11,
            ],
        ]);
    }
}
