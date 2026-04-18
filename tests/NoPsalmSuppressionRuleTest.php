<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoPsalmSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoPsalmSuppressionRule> */
final class NoPsalmSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPsalmSuppressionRule();
    }

    public function testForbidsPsalmSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/Suppression/PsalmSuppressionClass.php'], [
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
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
