<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoEmptyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoEmptyRule> */
#[CoversClass(NoEmptyRule::class)]
final class NoEmptyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEmptyRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('empty() is reported')]
    public function testForbidsEmpty(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/EmptyClass.php'], [
            [
                'Use of empty() is not allowed. Use explicit comparisons instead.',
                11,
            ],
        ]);
    }
}
