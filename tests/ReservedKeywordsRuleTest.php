<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ReservedKeywordsRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ReservedKeywordsRule> */
final class ReservedKeywordsRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new ReservedKeywordsRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            reservedKeywords: ['Forbidden'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsReservedKeywordInClassName(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/ReservedKeywordForbidden.php'], [
            [
                'Class name cannot contain reserved keyword "Forbidden" in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\ReservedKeywordForbidden.',
                7,
            ],
        ]);
    }

    public function testAllowsClassWithoutReservedKeyword(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/ReservedKeywordAllowed.php'], []);
    }

    public function testIgnoresAbstractClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedReservedKeywordForbidden.php'], []);
    }
}
