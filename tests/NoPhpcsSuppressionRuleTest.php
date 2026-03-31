<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoPhpcsSuppressionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoPhpcsSuppressionRule> */
final class NoPhpcsSuppressionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoPhpcsSuppressionRule();
    }

    public function testForbidsPhpcsSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/PhpcsSuppressionClass.php'], [
            [
                'Suppressing PHPCS errors is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\PhpcsSuppressionClass.',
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
