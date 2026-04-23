<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoHttpResponseHeaderRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoHttpResponseHeaderRule> */
final class NoHttpResponseHeaderRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoHttpResponseHeaderRule();
    }

    public function testForbidsHttpResponseHeader(): void
    {
        $this->analyse([__DIR__ . '/../data/Deprecated/HttpResponseHeaderClass.php'], [
            [
                'Use of $http_response_header is deprecated. Use an HTTP client instead.',
                13,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
