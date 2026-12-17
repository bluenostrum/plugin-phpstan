<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Test;

use Bluenostrum\PhpStan\Rule\Test\NoInheritedAssertCallRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoInheritedAssertCallRule> */
#[CoversClass(NoInheritedAssertCallRule::class)]
final class NoInheritedAssertCallRuleTest extends RuleTestCase
{
    private function expectedMessage(string $methodName): string
    {
        return sprintf(
            'Use ' . Assert::class . '::%1$s()'
            . ' — never call %1$s() via $this->, self::, static::, or parent::.',
            $methodName,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoInheritedAssertCallRule(
            reflectionProvider: $this->createReflectionProvider(),
        );
    }

    #[TestDox('Assertions called through the test case are reported')]
    public function testRule(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/Assert/NoInheritedAssertCallFixture.php'],
            [
                [$this->expectedMessage('assertSame'), 18],
                [$this->expectedMessage('assertTrue'), 23],
                [$this->expectedMessage('assertNotNull'), 28],
                [$this->expectedMessage('assertFalse'), 33],
                [$this->expectedMessage('assertInstanceOf'), 38],
            ],
        );
    }
}
