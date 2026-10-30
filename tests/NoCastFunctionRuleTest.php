<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoCastFunctionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoCastFunctionRule> */
#[CoversClass(NoCastFunctionRule::class)]
final class NoCastFunctionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastFunctionRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('Forbids cast functions')]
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
}
