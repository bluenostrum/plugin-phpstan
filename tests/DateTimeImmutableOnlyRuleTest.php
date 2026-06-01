<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\DateTimeImmutableOnlyRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeInterfaceUsage;
use Bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeUsage;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<DateTimeImmutableOnlyRule> */
final class DateTimeImmutableOnlyRuleTest extends RuleTestCase
{
    #[Override]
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

    public function testIgnoresInheritedMethods(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/InheritedDateTimeInterfaceUsage.php'], []);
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
