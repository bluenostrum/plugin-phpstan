<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoCompactRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoCompactRule> */
final class NoCompactRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCompactRule();
    }

    public function testForbidsCompact(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/CompactClass.php'], [
            [
                'Use of compact() is not allowed. Use an explicit array instead.',
                14,
            ],
        ]);
    }

    public function testAllowsExplicitArray(): void
    {
        $this->analyse([__DIR__ . '/../data/ExplicitArrayClass.php'], []);
    }
}
