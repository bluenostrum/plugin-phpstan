<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoMysqliExecuteRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoMysqliExecuteRule> */
#[CoversClass(NoMysqliExecuteRule::class)]
final class NoMysqliExecuteRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoMysqliExecuteRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('mysqli_execute() is reported')]
    public function testForbidsMysqliExecute(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/MysqliExecuteClass.php'], [
            [
                'Use of mysqli_execute() is deprecated. Use mysqli_stmt_execute() instead.',
                14,
            ],
        ]);
    }
}
