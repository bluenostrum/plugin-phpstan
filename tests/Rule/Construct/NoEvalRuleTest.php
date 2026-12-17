<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoEvalRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoEvalRule> */
#[CoversClass(NoEvalRule::class)]
final class NoEvalRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEvalRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('eval() is reported')]
    public function testForbidsEval(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/EvalClass.php'], [
            [
                'Use of eval() is not allowed.',
                11,
            ],
        ]);
    }
}
