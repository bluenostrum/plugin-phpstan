<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoAssertInstanceofNarrowingRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoAssertInstanceofNarrowingRule> */
final class NoAssertInstanceofNarrowingRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAssertInstanceofNarrowingRule(
            $this->createReflectionProvider(),
        );
    }

    public function testRule(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/Assert/NoAssertInstanceofNarrowingFixture.php'],
            [
                [
                    'Do not use assert() to narrow a polymorphic value'
                    . ' to a concrete subtype; use Assert::isInstanceOf()'
                    . ' instead — assert() may be disabled in production.',
                    16,
                ],
            ],
        );
    }
}
