<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Type;

use Bluenostrum\PhpStan\Rule\Type\EnumBackedTypeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<EnumBackedTypeRule> */
#[CoversClass(EnumBackedTypeRule::class)]
final class EnumBackedTypeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new EnumBackedTypeRule();
    }

    #[TestDox('Allows backed enum')]
    public function testAllowsBackedEnum(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Enum/BackedEnum.php'], []);
    }

    #[TestDox('Forbids unit enum')]
    public function testForbidsUnitEnum(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Enum/UnitEnum.php'], [
            [
                'Enum Bluenostrum\PhpStan\Tests\Rule\Fixture\Enum\UnitEnum must be backed by a scalar type (string or '
                    . 'int) to ensure serialization compatibility.',
                7,
            ],
        ]);
    }

    #[TestDox('Ignores regular classes')]
    public function testIgnoresRegularClasses(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ValidFinalClass.php'], []);
    }
}
