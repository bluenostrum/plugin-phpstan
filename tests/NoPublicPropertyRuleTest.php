<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoPublicPropertyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoPublicPropertyRule> */
final class NoPublicPropertyRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new NoPublicPropertyRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/PublicPropertyClass.php'], [
            [
                "Class 'bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock\PublicPropertyClass' property '\$publicProp' must not be public.",
                7,
            ],
        ]);
    }

    public function testAllowsNonPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoPublicPropertyClass.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedPublicPropertyClass.php'], []);
    }
}
