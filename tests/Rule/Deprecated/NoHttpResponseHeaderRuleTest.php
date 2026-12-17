<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Deprecated;

use Bluenostrum\PhpStan\Rule\Deprecated\NoHttpResponseHeaderRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoHttpResponseHeaderRule> */
#[CoversClass(NoHttpResponseHeaderRule::class)]
final class NoHttpResponseHeaderRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoHttpResponseHeaderRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('$http_response_header is reported')]
    public function testForbidsHttpResponseHeader(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Deprecated/HttpResponseHeaderClass.php'], [
            [
                'Use of $http_response_header is deprecated. Use an HTTP client instead.',
                13,
            ],
        ]);
    }
}
