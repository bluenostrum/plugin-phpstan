<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoCompactRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoCompactRule> */
#[CoversClass(NoCompactRule::class)]
final class NoCompactRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCompactRule();
    }

    #[TestDox('Allows explicit array')]
    public function testAllowsExplicitArray(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ExplicitArrayClass.php'], []);
    }

    #[TestDox('compact() is reported')]
    public function testForbidsCompact(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/CompactClass.php'], [
            [
                'Use of compact() is not allowed. Use an explicit array instead.',
                14,
            ],
        ]);
    }
}
