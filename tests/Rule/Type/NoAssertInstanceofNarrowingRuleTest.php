<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Type;

use Bluenostrum\PhpStan\Rule\Type\NoAssertInstanceofNarrowingRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoAssertInstanceofNarrowingRule> */
#[CoversClass(NoAssertInstanceofNarrowingRule::class)]
final class NoAssertInstanceofNarrowingRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAssertInstanceofNarrowingRule(
            $this->createReflectionProvider(),
        );
    }

    #[TestDox('assert() narrowing a parent type, object or mixed to a known class is reported')]
    public function testRule(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/Assert/NoAssertInstanceofNarrowingFixture.php'],
            [
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    16,
                ],
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    58,
                ],
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    63,
                ],
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    68,
                ],
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    83,
                ],
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    93,
                ],
            ],
        );
    }
}
