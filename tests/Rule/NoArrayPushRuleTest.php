<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoArrayPushRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoArrayPushRule> */
#[CoversClass(NoArrayPushRule::class)]
final class NoArrayPushRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoArrayPushRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/Fixture/MatchClass.php'], []);
    }

    #[TestDox('array_push() is reported')]
    public function testForbidsArrayPush(): void
    {
        $this->analyse([__DIR__ . '/Fixture/ForbiddenFunction/ArrayPushClass.php'], [
            [
                'Use of array_push() is not allowed. Use $array[] = $value instead.',
                12,
            ],
        ]);
    }
}
