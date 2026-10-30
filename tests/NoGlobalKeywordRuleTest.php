<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoGlobalKeywordRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoGlobalKeywordRule> */
#[CoversClass(NoGlobalKeywordRule::class)]
final class NoGlobalKeywordRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoGlobalKeywordRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('Forbids global keyword')]
    public function testForbidsGlobalKeyword(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/GlobalKeywordClass.php'], [
            [
                'Use of the global keyword is not allowed. Inject dependencies instead.',
                11,
            ],
        ]);
    }
}
