<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoGlobalKeywordRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoGlobalKeywordRule> */
final class NoGlobalKeywordRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoGlobalKeywordRule();
    }

    public function testForbidsGlobalKeyword(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/GlobalKeywordClass.php'], [
            [
                'Use of the global keyword is not allowed. Inject dependencies instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
