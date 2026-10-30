<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoTriggerErrorRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoTriggerErrorRule> */
#[CoversClass(NoTriggerErrorRule::class)]
final class NoTriggerErrorRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoTriggerErrorRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('trigger_error() is reported')]
    public function testForbidsTriggerError(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/TriggerErrorClass.php'], [
            [
                'Use of trigger_error() is not allowed. Throw an exception instead.',
                11,
            ],
        ]);
    }
}
