<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoGotoRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoGotoRule> */
#[CoversClass(NoGotoRule::class)]
final class NoGotoRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoGotoRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('goto is reported')]
    public function testForbidsGoto(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/GotoClass.php'], [
            [
                'Use of goto is not allowed.',
                11,
            ],
        ]);
    }
}
