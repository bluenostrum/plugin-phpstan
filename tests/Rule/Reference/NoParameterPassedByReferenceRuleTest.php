<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoParameterPassedByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoParameterPassedByReferenceRule> */
#[CoversClass(NoParameterPassedByReferenceRule::class)]
final class NoParameterPassedByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoParameterPassedByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('By-reference parameters of methods and closures are reported, by-value ones are not')]
    public function testForbidsParameterByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ParameterByReferenceClass.php'], [
            [
                'Parameter passed by reference (&) is not allowed.',
                10,
            ],
            [
                'Parameter passed by reference (&) is not allowed.',
                17,
            ],
        ]);
    }
}
