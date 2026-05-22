<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoExtractRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoExtractRule> */
final class NoExtractRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoExtractRule();
    }

    public function testForbidsExtract(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ExtractClass.php'], [
            [
                'Use of extract() is not allowed. Use explicit variable assignments instead.',
                11,
            ],
        ]);
    }

    public function testAllowsExplicitArrays(): void
    {
        $this->analyse([__DIR__ . '/../data/ExplicitArrayClass.php'], []);
    }
}
