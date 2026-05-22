<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\EnumBackedTypeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EnumBackedTypeRule> */
final class EnumBackedTypeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new EnumBackedTypeRule();
    }

    public function testForbidsUnitEnum(): void
    {
        $this->analyse([__DIR__ . '/../data/Enum/UnitEnum.php'], [
            [
                'Enum Bluenostrum\PhpStan\Tests\Rule\Data\Enum\UnitEnum must be backed by a scalar type (string or int) to ensure serialization compatibility.',
                7,
            ],
        ]);
    }

    public function testAllowsBackedEnum(): void
    {
        $this->analyse([__DIR__ . '/../data/Enum/BackedEnum.php'], []);
    }

    public function testIgnoresRegularClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidFinalClass.php'], []);
    }
}
