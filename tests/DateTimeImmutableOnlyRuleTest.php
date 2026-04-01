<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\DateTimeImmutableOnlyRule;
use bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeInterfaceUsage;
use bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeMultipleViolations;
use bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeUsage;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<DateTimeImmutableOnlyRule> */
final class DateTimeImmutableOnlyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DateTimeImmutableOnlyRule();
    }

    public function testForbidsDateTime(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeUsage.php'], [
            [
                "Property '" . DateTimeUsage::class . '::$createdAt\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeUsage::class . '::setDate()\' parameter \'$date\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeUsage::class . "::getDate()' return type uses 'DateTime' but only DateTimeImmutable (or classes extending it) are allowed.",
                7,
            ],
        ]);
    }

    public function testForbidsDateTimeInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeInterfaceUsage.php'], [
            [
                "Property '" . DateTimeInterfaceUsage::class . '::$createdAt\' uses \'DateTimeInterface\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeInterfaceUsage::class . '::setDate()\' parameter \'$date\' uses \'DateTimeInterface\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeInterfaceUsage::class . "::getDate()' return type uses 'DateTimeInterface' but only DateTimeImmutable (or classes extending it) are allowed.",
                7,
            ],
        ]);
    }

    public function testForbidsMultipleViolationsInSingleClass(): void
    {
        $class = DateTimeMultipleViolations::class;

        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeMultipleViolations.php'], [
            [
                "Property '" . $class . '::$createdAt\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Property '" . $class . '::$updatedAt\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . $class . '::setDates()\' parameter \'$createdAt\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . $class . '::setDates()\' parameter \'$updatedAt\' uses \'DateTime\' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . $class . "::getCreatedAt()' return type uses 'DateTime' but only DateTimeImmutable (or classes extending it) are allowed.",
                7,
            ],
            [
                "Method '" . $class . "::getUpdatedAt()' return type uses 'DateTime' but only DateTimeImmutable (or classes extending it) are allowed.",
                7,
            ],
        ]);
    }

    public function testAllowsDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeImmutableUsage.php'], []);
    }

    public function testAllowsDateTimeImmutableSubclass(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeImmutableSubclassUsage.php'], []);
    }

    public function testAllowsNullableDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/NullableDateTimeImmutableUsage.php'], []);
    }

    public function testIgnoresUnrelatedTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/UnrelatedTypes.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testIgnoresTraits(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
