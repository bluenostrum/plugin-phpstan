<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoMysqliExecuteRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoMysqliExecuteRule> */
final class NoMysqliExecuteRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoMysqliExecuteRule();
    }

    public function testForbidsMysqliExecute(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/MysqliExecuteClass.php'], [
            [
                'Use of mysqli_execute() is deprecated. Use mysqli_stmt_execute() instead.',
                14,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
