<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoElseIfRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoElseIfRule> */
final class NoElseIfRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoElseIfRule();
    }

    public function testForbidsElseIf(): void
    {
        $this->analyse([__DIR__ . '/../data/Else/ElseIfUsage.php'], [
            [
                'Use of elseif is not allowed. Use early returns instead.',
                13,
            ],
        ]);
    }

    public function testAllowsEarlyReturns(): void
    {
        $this->analyse([__DIR__ . '/../data/Else/EarlyReturnUsage.php'], []);
    }
}
