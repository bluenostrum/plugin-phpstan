<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoElseRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoElseRule> */
#[CoversClass(NoElseRule::class)]
final class NoElseRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoElseRule();
    }

    #[TestDox('Allows early returns')]
    public function testAllowsEarlyReturns(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Else/EarlyReturnUsage.php'], []);
    }

    #[TestDox('else is reported')]
    public function testForbidsElse(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Else/ElseUsage.php'], [
            [
                'Use of else is not allowed. Use early returns instead.',
                13,
            ],
        ]);
    }
}
