<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoEchoRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoEchoRule> */
final class NoEchoRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEchoRule();
    }

    public function testForbidsEcho(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/EchoClass.php'], [
            [
                'Use of echo is not allowed.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
