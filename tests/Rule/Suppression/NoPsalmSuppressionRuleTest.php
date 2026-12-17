<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Suppression;

use Bluenostrum\PhpStan\Rule\Suppression\NoPsalmSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoPsalmSuppressionRule> */
#[CoversClass(NoPsalmSuppressionRule::class)]
final class NoPsalmSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPsalmSuppressionRule();
    }

    #[TestDox('Allows class without suppression')]
    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/NoSuppressionClass.php'], []);
    }

    #[TestDox('Forbids psalm suppression')]
    public function testForbidsPsalmSuppression(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Suppression/PsalmSuppressionClass.php'], [
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
                11,
            ],
        ]);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('Reports each line holding a psalm suppression once, past unrelated comments')]
    public function testReportsEverySuppressionOnce(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Suppression/MultiplePsalmSuppressions.php'], [
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
                10,
            ],
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
                13,
            ],
        ]);
    }
}
