<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoElseRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoElseRule> */
final class NoElseRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoElseRule();
    }

    public function testForbidsElse(): void
    {
        $this->analyse([__DIR__ . '/../data/Else/ElseUsage.php'], [
            [
                'Use of else is not allowed. Use early returns instead.',
                13,
            ],
        ]);
    }

    public function testAllowsEarlyReturns(): void
    {
        $this->analyse([__DIR__ . '/../data/Else/EarlyReturnUsage.php'], []);
    }
}
