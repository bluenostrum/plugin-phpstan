<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Cast;

use Bluenostrum\PhpStan\Rule\Cast\NoCastToArrayRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoCastToArrayRule> */
#[CoversClass(NoCastToArrayRule::class)]
final class NoCastToArrayRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastToArrayRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Forbids cast to array')]
    public function testForbidsCastToArray(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Cast/CastToArrayClass.php'], [
            [
                'Casting to array with (array) is not allowed. Use explicit array construction instead.',
                11,
            ],
        ]);
    }
}
