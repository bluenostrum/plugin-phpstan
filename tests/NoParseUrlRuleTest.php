<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoParseUrlRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoParseUrlRule> */
#[CoversClass(NoParseUrlRule::class)]
final class NoParseUrlRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoParseUrlRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('parse_url() is reported')]
    public function testForbidsParseUrl(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/ParseUrlClass.php'], [
            [
                'Use of parse_url() is not allowed. Use the Uri extension (Uri\Rfc3986Uri) instead.',
                11,
            ],
        ]);
    }
}
