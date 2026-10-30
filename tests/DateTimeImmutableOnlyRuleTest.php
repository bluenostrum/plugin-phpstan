<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\DateTimeImmutableOnlyRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeInterfaceUsage;
use Bluenostrum\PhpStan\Tests\Rule\Data\DateTime\DateTimeUsage;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<DateTimeImmutableOnlyRule> */
#[CoversClass(DateTimeImmutableOnlyRule::class)]
final class DateTimeImmutableOnlyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new DateTimeImmutableOnlyRule();
    }

    #[TestDox('Allows DateTimeImmutable')]
    public function testAllowsDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeImmutableUsage.php'], []);
    }

    #[TestDox('Allows DateTimeImmutable subclass')]
    public function testAllowsDateTimeImmutableSubclass(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/DateTimeImmutableSubclassUsage.php'], []);
    }

    #[TestDox('Allows nullable DateTimeImmutable')]
    public function testAllowsNullableDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/NullableDateTimeImmutableUsage.php'], []);
    }

    #[TestDox('Forbids DateTime')]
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

    #[TestDox('Forbids DateTimeInterface')]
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

    #[TestDox('Ignores inherited methods')]
    public function testIgnoresInheritedMethods(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/InheritedDateTimeInterfaceUsage.php'], []);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    #[TestDox('Ignores traits')]
    public function testIgnoresTraits(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }

    #[TestDox('Ignores unrelated types')]
    public function testIgnoresUnrelatedTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/DateTime/UnrelatedTypes.php'], []);
    }
}
