<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSwitchRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSwitchRule> */
final class NoSwitchRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSwitchRule();
    }

    public function testForbidsSwitch(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/SwitchClass.php'], [
            [
                'Use of switch is not allowed. Use match expression instead.',
                11,
            ],
        ]);
    }

    public function testAllowsMatch(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
