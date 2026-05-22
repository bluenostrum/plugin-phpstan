<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoShellExecutionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoShellExecutionRule> */
final class NoShellExecutionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoShellExecutionRule();
    }

    public function testForbidsShellExecution(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ShellExecutionClass.php'], [
            [
                'Use of backtick shell execution is not allowed. Use Process component instead.',
                11,
            ],
            [
                'Call to exec() is not allowed. Use Process component instead.',
                16,
            ],
            [
                'Call to shell_exec() is not allowed. Use Process component instead.',
                21,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
