<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Assert;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function strlen;

// (a) POSITIVE: assertions inherited through the test case — flagged
class InheritedAssertFixtureTest extends TestCase
{
    public function testThisCall(): void
    {
        $this->assertSame('a', 'a'); // error on this line
    }

    public function testSelfCall(): void
    {
        self::assertTrue(true); // error on this line
    }

    public function testStaticCall(): void
    {
        static::assertNotNull('x'); // error on this line
    }

    public function testParentCall(): void
    {
        parent::assertFalse(false); // error on this line
    }

    public function testExplicitClassCall(): void
    {
        TestCase::assertInstanceOf(TestCase::class, $this); // error on this line
    }

    // (b) NEGATIVE: direct call on the Assert class — NOT flagged
    public function testAssertClassCall(): void
    {
        Assert::assertSame('a', 'a'); // no error
    }

    // (c) NEGATIVE: assert-prefixed helper declared in this class — NOT flagged
    public function testCustomHelper(): void
    {
        $this->assertBothEmpty('', ''); // no error — declared here, not in Assert
    }

    private function assertBothEmpty(string $left, string $right): void
    {
        Assert::assertSame('', $left);
        Assert::assertSame('', $right);
    }

    // (d) NEGATIVE: non-assert TestCase method via $this — NOT flagged
    public function testExpectException(): void
    {
        $this->expectException(RuntimeException::class); // no error

        throw new RuntimeException('expected');
    }

    // (e) NEGATIVE: dynamic method name and dynamic class — NOT flagged
    public function testDynamicCalls(): void
    {
        $methodName = 'assertTrue';
        $this->{$methodName}(true); // no error — name is not an identifier

        $class = self::class;
        $class::assertTrue(true); // no error — class is not a name node
    }

    // (f) NEGATIVE: unresolvable assert-prefixed calls — NOT flagged
    public function testUnknownMethod(): void
    {
        $this->assertSomethingUndefined(); // no error — no method reflection
        self::assertSomethingUndefined(); // no error — method not found on class
        InheritedAssertFixtureTest::assertBothEmpty('', ''); // no error — class not in reflection provider
    }
}

// (g) NEGATIVE: assert-prefixed method outside the PHPUnit hierarchy — NOT flagged
class InheritedAssertValidator
{
    public function run(): int
    {
        $this->assertValid('input'); // no error — declaring class is not Assert
        self::assertStaticValid('input'); // no error — declaring class is not Assert
        self::reset(); // no error — not an assertion

        return strlen('done'); // plain function call exercises the fallthrough
    }

    private function assertValid(string $value): void
    {
        Assert::assertNotSame('', $value);
    }

    private static function assertStaticValid(string $value): void
    {
        Assert::assertNotSame('', $value);
    }

    private static function reset(): void
    {
    }
}
