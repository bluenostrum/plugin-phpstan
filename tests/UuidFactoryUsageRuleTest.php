<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\UuidFactoryUsageRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<UuidFactoryUsageRule> */
final class UuidFactoryUsageRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new UuidFactoryUsageRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsDirectUuidCall(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/UuidDirectCall.php'], [
            [
                'Direct call to Uuid::uuid7() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\UuidDirectCall. Use dependency injection of bluenostrum\Core\Uuid\UuidFactory instead.',
                13,
            ],
        ]);
    }

    public function testAllowsUuidFactoryUsage(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/UuidValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedUuidUsage.php'], []);
    }
}
