<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoErrorSuppressionRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoErrorSuppressionRule> */
#[CoversClass(NoErrorSuppressionRule::class)]
final class NoErrorSuppressionRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoErrorSuppressionRule();
    }

    #[TestDox('Allows normal calls')]
    public function testAllowsNormalCalls(): void
    {
        $this->analyse([__DIR__ . '/../data/NoErrorSuppressionClass.php'], []);
    }

    #[TestDox('Forbids error suppression')]
    public function testForbidsErrorSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ErrorSuppressionClass.php'], [
            [
                'Use of the @ error suppression operator is not allowed. Handle errors explicitly.',
                11,
            ],
        ]);
    }
}
