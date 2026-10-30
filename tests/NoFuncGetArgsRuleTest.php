<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoFuncGetArgsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoFuncGetArgsRule> */
#[CoversClass(NoFuncGetArgsRule::class)]
final class NoFuncGetArgsRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoFuncGetArgsRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('func_get_args() is reported')]
    public function testForbidsFuncGetArgs(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/FuncGetArgsClass.php'], [
            [
                'Use of func_get_args() is not allowed. Use variadic parameters instead.',
                11,
            ],
        ]);
    }
}
