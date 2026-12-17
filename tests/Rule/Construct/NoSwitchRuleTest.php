<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoSwitchRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoSwitchRule> */
#[CoversClass(NoSwitchRule::class)]
final class NoSwitchRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSwitchRule();
    }

    #[TestDox('Allows match')]
    public function testAllowsMatch(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('switch is reported')]
    public function testForbidsSwitch(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/SwitchClass.php'], [
            [
                'Use of switch is not allowed. Use match expression instead.',
                11,
            ],
        ]);
    }
}
