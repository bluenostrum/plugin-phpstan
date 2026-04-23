<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoArrayPushRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoArrayPushRule> */
final class NoArrayPushRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoArrayPushRule();
    }

    public function testForbidsArrayPush(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/ArrayPushClass.php'], [
            [
                'Use of array_push() is not allowed. Use $array[] = $value instead.',
                12,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
