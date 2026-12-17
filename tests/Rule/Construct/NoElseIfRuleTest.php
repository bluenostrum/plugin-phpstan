<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoElseIfRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoElseIfRule> */
#[CoversClass(NoElseIfRule::class)]
final class NoElseIfRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoElseIfRule();
    }

    #[TestDox('Allows early returns')]
    public function testAllowsEarlyReturns(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Else/EarlyReturnUsage.php'], []);
    }

    #[TestDox('elseif is reported')]
    public function testForbidsElseIf(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Else/ElseIfUsage.php'], [
            [
                'Use of elseif is not allowed. Use early returns instead.',
                13,
            ],
        ]);
    }
}
