<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\EnumBackedTypeRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EnumBackedTypeRule> */
final class EnumBackedTypeRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new EnumBackedTypeRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsUnitEnum(): void
    {
        $this->analyse([__DIR__ . '/../data/UnitEnum.php'], [
            [
                'Enum bluenostrum\PhpStan\Tests\Rule\Data\UnitEnum must be backed by a scalar type (string or int) to ensure serialization compatibility.',
                7,
            ],
        ]);
    }

    public function testAllowsBackedEnum(): void
    {
        $this->analyse([__DIR__ . '/../data/BackedEnum.php'], []);
    }

    public function testIgnoresRegularClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/ReservedKeywordAllowed.php'], []);
    }

    public function testExcludePatternSkipsMatchingEnum(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedUnitEnum.php'], []);
    }
}
