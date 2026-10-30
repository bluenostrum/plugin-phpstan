<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoPhpcsSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoPhpcsSuppressionRule> */
#[CoversClass(NoPhpcsSuppressionRule::class)]
final class NoPhpcsSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPhpcsSuppressionRule();
    }

    #[TestDox('Allows class without suppression')]
    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/NoSuppressionClass.php'], []);
    }

    #[TestDox('Forbids PHPCS suppression')]
    public function testForbidsPhpcsSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/Suppression/PhpcsSuppressionClass.php'], [
            [
                'Suppressing PHPCS errors is not allowed.',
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
