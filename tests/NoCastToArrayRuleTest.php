<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoCastToArrayRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoCastToArrayRule> */
final class NoCastToArrayRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastToArrayRule();
    }

    public function testForbidsCastToArray(): void
    {
        $this->analyse([__DIR__ . '/../data/Cast/CastToArrayClass.php'], [
            [
                'Casting to array with (array) is not allowed. Use explicit array construction instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
