<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoArrayItemByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoArrayItemByReferenceRule> */
#[CoversClass(NoArrayItemByReferenceRule::class)]
final class NoArrayItemByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoArrayItemByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Array items and destructuring targets by reference are reported, by-value items are not')]
    public function testForbidsArrayItemByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ArrayItemByReferenceClass.php'], [
            [
                'Array item by reference (&) is not allowed.',
                14,
            ],
            [
                'Array item by reference (&) is not allowed.',
                14,
            ],
            [
                'Array item by reference (&) is not allowed.',
                15,
            ],
        ]);
    }
}
