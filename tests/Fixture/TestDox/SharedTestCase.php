<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\TestDox;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

// Abstract bases hold shared tests, so they are checked like concrete cases.
abstract class SharedTestCase extends TestCase
{
    // (a) NEGATIVE: sentence present — NOT flagged
    #[TestDox('Shared behaviour holds for every implementation')]
    public function testSharedWithSentence(): void
    {
        Assert::assertTrue(true);
    }

    // (b) POSITIVE: shared test without TestDox — flagged
    public function testSharedWithoutTestDox(): void
    {
        Assert::assertTrue(true);
    }

    // (c) NEGATIVE: abstract method has no body to document — NOT flagged
    abstract public function testImplementedBySubclass(): void;

    // (d) NEGATIVE: template method is not a test — NOT flagged
    abstract protected function subject(): object;
}
