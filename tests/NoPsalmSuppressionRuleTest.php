<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoPsalmSuppressionRule;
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
        $this->analyse([__DIR__ . '/../data/NoSuppressionClass.php'], []);
    }

    #[TestDox('Forbids psalm suppression')]
    public function testForbidsPsalmSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/Suppression/PsalmSuppressionClass.php'], [
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
                11,
            ],
        ]);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }
}
