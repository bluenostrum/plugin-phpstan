<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoCastFunctionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoCastFunctionRule> */
final class NoCastFunctionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastFunctionRule();
    }

    public function testForbidsCastFunctions(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/CastFunctionClass.php'], [
            [
                'Use of intval() is not allowed. Use explicit type casting instead.',
                11,
            ],
            [
                'Use of strval() is not allowed. Use explicit type casting instead.',
                16,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
