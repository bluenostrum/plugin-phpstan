<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Suppression;

use Bluenostrum\PhpStan\Rule\Suppression\NoInfectionSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoInfectionSuppressionRule> */
#[CoversClass(NoInfectionSuppressionRule::class)]
final class NoInfectionSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoInfectionSuppressionRule();
    }

    #[TestDox('Allows class without suppression')]
    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/NoSuppressionClass.php'], []);
    }

    #[TestDox('Forbids infection suppression')]
    public function testForbidsInfectionSuppression(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Suppression/InfectionSuppressionClass.php'], [
            [
                'Suppressing Infection mutations with @infection-ignore is not allowed.',
                11,
            ],
        ]);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('Reports each line holding a Infection suppression once, past unrelated comments')]
    public function testReportsEverySuppressionOnce(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Suppression/MultipleInfectionSuppressions.php'], [
            [
                'Suppressing Infection mutations with @infection-ignore is not allowed.',
                10,
            ],
            [
                'Suppressing Infection mutations with @infection-ignore is not allowed.',
                13,
            ],
        ]);
    }
}
