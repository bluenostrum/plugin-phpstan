<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoPhpcsSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoPhpcsSuppressionRule> */
final class NoPhpcsSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPhpcsSuppressionRule();
    }

    public function testForbidsPhpcsSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/Suppression/PhpcsSuppressionClass.php'], [
            [
                'Suppressing PHPCS errors is not allowed.',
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
