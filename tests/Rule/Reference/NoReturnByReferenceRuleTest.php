<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoReturnByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoReturnByReferenceRule> */
#[CoversClass(NoReturnByReferenceRule::class)]
final class NoReturnByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoReturnByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Methods and closures returning by reference are reported, plain ones are not')]
    public function testForbidsReturnByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ReturnByReferenceClass.php'], [
            [
                'Returning by reference (&) is not allowed.',
                13,
            ],
            [
                'Returning by reference (&) is not allowed.',
                26,
            ],
        ]);
    }
}
