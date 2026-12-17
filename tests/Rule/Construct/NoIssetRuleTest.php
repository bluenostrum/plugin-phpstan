<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoIssetRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoIssetRule> */
#[CoversClass(NoIssetRule::class)]
final class NoIssetRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoIssetRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('isset() is reported')]
    public function testForbidsIsset(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/IssetClass.php'], [
            [
                'Use of isset() is not allowed. Use explicit null comparisons instead.',
                11,
            ],
        ]);
    }
}
