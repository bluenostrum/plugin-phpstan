<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\ForbiddenAttributeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<ForbiddenAttributeRule> */
#[CoversClass(ForbiddenAttributeRule::class)]
final class ForbiddenAttributeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ForbiddenAttributeRule(
            attributeClass: AllowMockObjectsWithoutExpectations::class,
            identifier: 'bluenostrum.test.allowMockObjectsWithoutExpectations',
            message: 'Every mock must have expectations that verify behavior.',
        );
    }

    #[TestDox('#[DoesNotPerformAssertions] is ignored')]
    public function testIgnoresDoesNotPerformAssertions(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/ClassWithDoesNotPerformAssertions.php'], []);
    }

    #[TestDox('#[IgnoreDeprecations] is ignored')]
    public function testIgnoresIgnoreDeprecations(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/ClassWithIgnoreDeprecations.php'], []);
    }

    #[TestDox('Ignores other attributes')]
    public function testIgnoresOtherAttributes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/ClassWithoutForbiddenAttribute.php'], []);
    }

    #[TestDox('#[WithoutErrorHandler] is ignored')]
    public function testIgnoresWithoutErrorHandler(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/ClassWithWithoutErrorHandler.php'], []);
    }

    #[TestDox('Reports class-level attribute')]
    public function testReportsClassLevelAttribute(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/ClassWithForbiddenAttribute.php'], [
            [
                'Usage of #[AllowMockObjectsWithoutExpectations] is forbidden.'
                . ' Every mock must have expectations that verify behavior.',
                9,
            ],
        ]);
    }

    #[TestDox('Reports method-level attribute')]
    public function testReportsMethodLevelAttribute(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenAttribute/MethodWithForbiddenAttribute.php'], [
            [
                'Usage of #[AllowMockObjectsWithoutExpectations] is forbidden.'
                . ' Every mock must have expectations that verify behavior.',
                11,
            ],
        ]);
    }
}
