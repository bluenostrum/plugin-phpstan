<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoErrorSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoErrorSuppressionRule> */
final class NoErrorSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoErrorSuppressionRule();
    }

    public function testForbidsErrorSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ErrorSuppressionClass.php'], [
            [
                'Use of the @ error suppression operator is not allowed. Handle errors explicitly.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCalls(): void
    {
        $this->analyse([__DIR__ . '/../data/NoErrorSuppressionClass.php'], []);
    }
}
