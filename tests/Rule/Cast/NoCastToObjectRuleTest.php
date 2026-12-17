<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Cast;

use Bluenostrum\PhpStan\Rule\Cast\NoCastToObjectRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoCastToObjectRule> */
#[CoversClass(NoCastToObjectRule::class)]
final class NoCastToObjectRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoCastToObjectRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Forbids cast to object')]
    public function testForbidsCastToObject(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Cast/CastToObjectClass.php'], [
            [
                'Casting to object with (object) is not allowed. Use a typed class instead.',
                11,
            ],
        ]);
    }
}
