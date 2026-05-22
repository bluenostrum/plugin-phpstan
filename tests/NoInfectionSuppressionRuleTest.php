<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoInfectionSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoInfectionSuppressionRule> */
final class NoInfectionSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoInfectionSuppressionRule();
    }

    public function testForbidsInfectionSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/Suppression/InfectionSuppressionClass.php'], [
            [
                'Suppressing Infection mutations with @infection-ignore is not allowed.',
                11,
            ],
        ]);
    }

    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/NoSuppressionClass.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }
}
