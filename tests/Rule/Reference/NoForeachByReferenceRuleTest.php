<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoForeachByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoForeachByReferenceRule> */
#[CoversClass(NoForeachByReferenceRule::class)]
final class NoForeachByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoForeachByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('foreach by reference is reported, foreach by value is not')]
    public function testForbidsForeachByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForeachByReferenceClass.php'], [
            [
                'foreach by reference (&) is not allowed.',
                12,
            ],
        ]);
    }
}
