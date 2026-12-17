<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoShellExecutionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoShellExecutionRule> */
#[CoversClass(NoShellExecutionRule::class)]
final class NoShellExecutionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoShellExecutionRule();
    }

    #[TestDox('Allows a constant named like a shell function')]
    public function testAllowsConstantNamedLikeShellFunction(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/ShellNamedConstant.php'], []);
    }

    #[TestDox('Allows a dynamic call and other functions')]
    public function testAllowsDynamicCallAndOtherFunctions(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/ShellLikeCalls.php'], []);
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Forbids shell execution')]
    public function testForbidsShellExecution(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/ShellExecutionClass.php'], [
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
}
