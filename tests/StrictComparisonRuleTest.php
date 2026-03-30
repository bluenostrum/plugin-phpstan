<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\StrictComparisonRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<StrictComparisonRule> */
final class StrictComparisonRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new StrictComparisonRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsLooseEqualComparison(): void
    {
        $this->analyse([__DIR__ . '/../data/LooseComparisonClass.php'], [
            [
                'Loose comparison (==) is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\LooseComparisonClass. Use strict comparison (===) instead.',
                11,
            ],
            [
                'Loose comparison (!=) is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\LooseComparisonClass. Use strict comparison (!==) instead.',
                16,
            ],
        ]);
    }

    public function testAllowsStrictComparison(): void
    {
        $this->analyse([__DIR__ . '/../data/StrictComparisonClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedLooseComparisonClass.php'], []);
    }
}
