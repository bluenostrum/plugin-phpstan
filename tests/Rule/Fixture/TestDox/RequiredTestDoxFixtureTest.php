<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\TestDox;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[TestDox('Class-level TestDox only sets the report prefix')]
final class RequiredTestDoxFixtureTest extends TestCase
{
    private const string SENTENCE = 'Resolves the sentence from a constant';

    // (a) NEGATIVE: literal sentence — NOT flagged
    #[TestDox('Adds two numbers')]
    public function testWithSentence(): void
    {
        Assert::assertSame(2, 1 + 1);
    }

    // (b) POSITIVE: no attribute at all — flagged
    public function testWithoutTestDox(): void
    {
        Assert::assertTrue(true);
    }

    // (c) POSITIVE: #[Test] without the test prefix and no TestDox — flagged
    #[Test]
    public function attributeMarkedWithoutTestDox(): void
    {
        Assert::assertTrue(true);
    }

    // (d) POSITIVE: empty sentence — flagged
    #[TestDox('')]
    public function testWithEmptySentence(): void
    {
        Assert::assertTrue(true);
    }

    // (e) POSITIVE: blank sentence — flagged
    #[TestDox('   ')]
    public function testWithBlankSentence(): void
    {
        Assert::assertTrue(true);
    }

    // (f) NEGATIVE: constant resolving to a non-empty string — NOT flagged
    #[TestDox(self::SENTENCE)]
    public function testWithConstantSentence(): void
    {
        Assert::assertTrue(true);
    }

    // (g) NEGATIVE: placeholder sentence on a data-provider test — NOT flagged
    #[DataProvider('values')]
    #[TestDox('Accepts $value')]
    public function testWithPlaceholder(int $value): void
    {
        Assert::assertGreaterThan(0, $value);
    }

    // (h) NEGATIVE: #[Test] with a sentence — NOT flagged
    #[Test]
    #[TestDox('Runs an attribute-marked test')]
    public function attributeMarkedWithSentence(): void
    {
        Assert::assertTrue(true);
    }

    // (i) NEGATIVE: data provider is not a test — NOT flagged
    /** @return iterable<string, array{int}> */
    public static function values(): iterable
    {
        yield 'one' => [1];
    }

    // (j) NEGATIVE: helper is not a test — NOT flagged
    public function helperWithoutTestDox(): int
    {
        return 1;
    }

    // (k) NEGATIVE: non-public method is not a test — NOT flagged
    protected function testingHelper(): void
    {
    }

    // (l) POSITIVE: no sentence given — flagged
    #[TestDox]
    public function testWithoutSentence(): void
    {
        Assert::assertTrue(true);
    }

    // (m) POSITIVE: a sentence that does not resolve to a constant string — flagged
    #[TestDox(PHP_OS)]
    public function testWithUnresolvedSentence(): void
    {
        Assert::assertTrue(true);
    }
}
