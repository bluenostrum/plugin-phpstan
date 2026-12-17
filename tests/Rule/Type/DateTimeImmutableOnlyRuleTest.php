<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Type;

use Bluenostrum\PhpStan\Rule\Type\DateTimeImmutableOnlyRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime\DateTimeInterfaceUsage;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime\DateTimeUsage;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime\MixedDateTimeUsage;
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
        $this->analyse([__DIR__ . '/../Fixture/DateTime/DateTimeImmutableUsage.php'], []);
    }

    #[TestDox('Allows DateTimeImmutable subclass')]
    public function testAllowsDateTimeImmutableSubclass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/DateTimeImmutableSubclassUsage.php'], []);
    }

    #[TestDox('Allows nullable DateTimeImmutable')]
    public function testAllowsNullableDateTimeImmutable(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/NullableDateTimeImmutableUsage.php'], []);
    }

    #[TestDox('Forbids DateTime')]
    public function testForbidsDateTime(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/DateTimeUsage.php'], [
            [
                "Property '" . DateTimeUsage::class . '::$createdAt\' uses \'DateTime\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeUsage::class . '::setDate()\' parameter \'$date\' uses \'DateTime\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeUsage::class . "::getDate()' return type uses 'DateTime'"
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
        ]);
    }

    #[TestDox('Forbids DateTimeInterface')]
    public function testForbidsDateTimeInterface(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/DateTimeInterfaceUsage.php'], [
            [
                "Property '" . DateTimeInterfaceUsage::class . '::$createdAt\' uses \'DateTimeInterface\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . DateTimeInterfaceUsage::class . '::setDate()\' parameter \'$date\''
                    . " uses 'DateTimeInterface' but only DateTimeImmutable (or classes extending it) are allowed.",
                7,
            ],
            [
                "Method '" . DateTimeInterfaceUsage::class . "::getDate()' return type uses 'DateTimeInterface'"
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
        ]);
    }

    #[TestDox('Reports every forbidden member, nullable types, and each offending parameter and return of one method')]
    public function testForbidsEveryMemberOfMixedClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/MixedDateTimeUsage.php'], [
            [
                "Property '" . MixedDateTimeUsage::class . '::$nullable\' uses \'DateTime\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Property '" . MixedDateTimeUsage::class . '::$other\' uses \'DateTime\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . MixedDateTimeUsage::class . '::convert()\' parameter \'$date\' uses \'DateTime\''
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
            [
                "Method '" . MixedDateTimeUsage::class . "::convert()' return type uses 'DateTime'"
                    . ' but only DateTimeImmutable (or classes extending it) are allowed.',
                7,
            ],
        ]);
    }

    #[TestDox('Ignores inherited properties and methods')]
    public function testIgnoresInheritedPropertiesAndMethods(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/InheritedDateTimeInterfaceUsage.php'], []);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('Ignores interfaces declaring DateTime members')]
    public function testIgnoresInterfacesDeclaringDateTime(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/DateTimeInterfaceDeclaration.php'], []);
    }

    #[TestDox('Ignores traits')]
    public function testIgnoresTraits(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('Ignores unrelated types')]
    public function testIgnoresUnrelatedTypes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/UnrelatedTypes.php'], []);
    }
}
