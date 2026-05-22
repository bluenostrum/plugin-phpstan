<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ForbiddenAttributeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;

/** @extends RuleTestCase<ForbiddenAttributeRule> */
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

    public function testIgnoresOtherAttributes(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/ClassWithoutForbiddenAttribute.php'], []);
    }

    public function testReportsClassLevelAttribute(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/ClassWithForbiddenAttribute.php'], [
            [
                'Usage of #[AllowMockObjectsWithoutExpectations] is forbidden.'
                . ' Every mock must have expectations that verify behavior.',
                9,
            ],
        ]);
    }

    public function testReportsMethodLevelAttribute(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/MethodWithForbiddenAttribute.php'], [
            [
                'Usage of #[AllowMockObjectsWithoutExpectations] is forbidden.'
                . ' Every mock must have expectations that verify behavior.',
                11,
            ],
        ]);
    }

    public function testIgnoresIgnoreDeprecations(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/ClassWithIgnoreDeprecations.php'], []);
    }

    public function testIgnoresWithoutErrorHandler(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/ClassWithWithoutErrorHandler.php'], []);
    }

    public function testIgnoresDoesNotPerformAssertions(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenAttribute/ClassWithDoesNotPerformAssertions.php'], []);
    }
}
