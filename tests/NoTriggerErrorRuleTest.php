<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoTriggerErrorRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoTriggerErrorRule> */
final class NoTriggerErrorRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoTriggerErrorRule();
    }

    public function testForbidsTriggerError(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/TriggerErrorClass.php'], [
            [
                'Use of trigger_error() is not allowed. Throw an exception instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
