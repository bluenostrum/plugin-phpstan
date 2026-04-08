<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\DeletionEventRecordingRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<DeletionEventRecordingRule> */
final class DeletionEventRecordingRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new DeletionEventRecordingRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsManualRecordEntityDeletedCall(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/DeletionManualCall.php'], [
            [
                'Manual call to recordEntityDeleted() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\DeletionManualCall. Use $entityManager->remove($entity) instead; DomainEventOutboxSubscriber records the deletion event automatically.',
                13,
            ],
        ]);
    }

    public function testAllowsEntityManagerRemove(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/DeletionValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedDeletionUsage.php'], []);
    }
}
