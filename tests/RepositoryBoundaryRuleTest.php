<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\RepositoryBoundaryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<RepositoryBoundaryRule> */
final class RepositoryBoundaryRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new RepositoryBoundaryRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsEntityManagerPersist(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/RepositoryPersistCall.php'], [
            [
                'Direct call to EntityManagerInterface->persist() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\RepositoryPersistCall. Repositories must not perform write operations.',
                18,
            ],
        ]);
    }

    public function testForbidsEntityManagerFlush(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/RepositoryFlushCall.php'], [
            [
                'Direct call to EntityManagerInterface->flush() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\RepositoryFlushCall. Repositories must not perform write operations.',
                18,
            ],
        ]);
    }

    public function testAllowsReadOperations(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/RepositoryValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedRepositoryUsage.php'], []);
    }
}
