<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoExtractRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoExtractRule> */
#[CoversClass(NoExtractRule::class)]
final class NoExtractRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoExtractRule();
    }

    #[TestDox('Allows explicit arrays')]
    public function testAllowsExplicitArrays(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ExplicitArrayClass.php'], []);
    }

    #[TestDox('extract() is reported')]
    public function testForbidsExtract(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/ExtractClass.php'], [
            [
                'Use of extract() is not allowed. Use explicit variable assignments instead.',
                11,
            ],
        ]);
    }
}
