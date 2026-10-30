<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoIsNullRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoIsNullRule> */
#[CoversClass(NoIsNullRule::class)]
final class NoIsNullRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoIsNullRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('is_null() is reported')]
    public function testForbidsIsNull(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/IsNullClass.php'], [
            [
                'Use of is_null() is not allowed. Use === null instead.',
                11,
            ],
        ]);
    }
}
