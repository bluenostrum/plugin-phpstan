<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoIsNullRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoIsNullRule> */
final class NoIsNullRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoIsNullRule();
    }

    public function testForbidsIsNull(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/IsNullClass.php'], [
            [
                'Use of is_null() is not allowed. Use === null instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
