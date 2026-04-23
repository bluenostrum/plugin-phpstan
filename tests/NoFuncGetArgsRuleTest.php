<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoFuncGetArgsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoFuncGetArgsRule> */
final class NoFuncGetArgsRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoFuncGetArgsRule();
    }

    public function testForbidsFuncGetArgs(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/FuncGetArgsClass.php'], [
            [
                'Use of func_get_args() is not allowed. Use variadic parameters instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
