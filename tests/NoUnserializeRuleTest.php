<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoUnserializeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoUnserializeRule> */
#[CoversClass(NoUnserializeRule::class)]
final class NoUnserializeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoUnserializeRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }

    #[TestDox('unserialize() is reported')]
    public function testForbidsUnserialize(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/UnserializeClass.php'], [
            [
                'Use of unserialize() is not allowed. Use json_decode() instead.',
                11,
            ],
        ]);
    }
}
