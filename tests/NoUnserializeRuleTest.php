<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoUnserializeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoUnserializeRule> */
final class NoUnserializeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoUnserializeRule();
    }

    public function testForbidsUnserialize(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/UnserializeClass.php'], [
            [
                'Use of unserialize() is not allowed. Use json_decode() instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
