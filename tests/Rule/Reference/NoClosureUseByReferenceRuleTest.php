<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoClosureUseByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoClosureUseByReferenceRule> */
#[CoversClass(NoClosureUseByReferenceRule::class)]
final class NoClosureUseByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoClosureUseByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Only the by-reference use is reported, on its own line; by-value uses and arrow functions are not')]
    public function testForbidsClosureUseByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ClosureUseByReferenceClass.php'], [
            [
                'Closure use by reference (&) is not allowed.',
                17,
            ],
            [
                'Closure use by reference (&) is not allowed.',
                18,
            ],
        ]);
    }
}
