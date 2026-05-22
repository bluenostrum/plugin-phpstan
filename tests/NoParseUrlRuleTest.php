<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoParseUrlRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoParseUrlRule> */
final class NoParseUrlRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoParseUrlRule();
    }

    public function testForbidsParseUrl(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ParseUrlClass.php'], [
            [
                'Use of parse_url() is not allowed. Use the Uri extension (Uri\Rfc3986Uri) instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
