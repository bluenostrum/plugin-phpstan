<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoEmptyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoEmptyRule> */
final class NoEmptyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEmptyRule();
    }

    public function testForbidsEmpty(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/EmptyClass.php'], [
            [
                'Use of empty() is not allowed. Use explicit comparisons instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
