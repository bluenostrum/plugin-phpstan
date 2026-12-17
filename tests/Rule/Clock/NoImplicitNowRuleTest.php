<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Clock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\InterfaceExemption;
use Bluenostrum\PhpStan\Rule\Clock\NoImplicitNowRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoImplicitNowRule> */
#[CoversClass(NoImplicitNowRule::class)]
#[CoversClass(InterfaceExemption::class)]
final class NoImplicitNowRuleTest extends RuleTestCase
{
    private const string ADVICE = ' reads the system clock.'
        . ' Inject a PSR-20 ClockInterface, or pass the instant, instead.';

    #[Override]
    protected function getRule(): Rule
    {
        return new NoImplicitNowRule();
    }

    #[TestDox('A clock implementation, direct or inherited, may read the system clock')]
    public function testClockImplementationsAreExempt(): void
    {
        $files = [__DIR__ . '/../Fixture/DateTime/SystemClock.php', __DIR__ . '/../Fixture/DateTime/OffsetClock.php'];

        $this->analyse($files, []);
    }

    #[TestDox('An explicit or unresolved instant, another class and a dynamic class pass')]
    public function testExplicitInstantsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/ExplicitInstant.php'], []);
    }

    #[TestDox('A missing, null, empty or now argument is reported under the name the code wrote')]
    public function testImplicitNowIsReported(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DateTime/ImplicitNow.php'], [
            ['new DateTimeImmutable()' . self::ADVICE, 15],
            ['new DateTimeImmutable()' . self::ADVICE, 20],
            ['new DateTimeImmutable()' . self::ADVICE, 25],
            ['new DateTimeImmutable()' . self::ADVICE, 30],
            ['new DateTimeImmutable()' . self::ADVICE, 35],
            ['new DateTimeImmutable()' . self::ADVICE, 40],
            ['new DateTimeImmutable()' . self::ADVICE, 45],
            ['new datetimeimmutable()' . self::ADVICE, 50],
        ]);
    }

    #[TestDox('A class extending DateTimeImmutable is reported too')]
    public function testSubclassIsReported(): void
    {
        $files = [__DIR__ . '/../Fixture/DateTime/Stamp.php', __DIR__ . '/../Fixture/DateTime/ImplicitNowSubclass.php'];

        $this->analyse($files, [
            ['new Stamp()' . self::ADVICE, 11],
        ]);
    }
}
