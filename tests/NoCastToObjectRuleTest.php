<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoCastToObjectRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoCastToObjectRule> */
final class NoCastToObjectRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastToObjectRule();
    }

    public function testForbidsCastToObject(): void
    {
        $this->analyse([__DIR__ . '/../data/Cast/CastToObjectClass.php'], [
            [
                'Casting to object with (object) is not allowed. Use a typed class instead.',
                11,
            ],
        ]);
    }

    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../data/MatchClass.php'], []);
    }
}
