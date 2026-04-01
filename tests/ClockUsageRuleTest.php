<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ClockUsageRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ClockUsageRule> */
final class ClockUsageRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new ClockUsageRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsDirectDateTimeImmutableInstantiation(): void
    {
        $this->analyse([__DIR__ . '/../data/Clock/ClockDirectInstantiation.php'], [
            [
                'Direct instantiation of DateTimeImmutable is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Clock\ClockDirectInstantiation. Use bluenostrum\Core\Clock\Clock or Psr\Clock\ClockInterface instead.',
                11,
            ],
        ]);
    }

    public function testForbidsStaticCallOnDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../data/Clock/ClockStaticCall.php'], [
            [
                'Static call to DateTimeImmutable::createFromFormat() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Clock\ClockStaticCall. Use bluenostrum\Core\Clock\Clock or Psr\Clock\ClockInterface instead.',
                11,
            ],
        ]);
    }

    public function testAllowsClockInterfaceUsage(): void
    {
        $this->analyse([__DIR__ . '/../data/Clock/ClockValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedClockUsage.php'], []);
    }
}
