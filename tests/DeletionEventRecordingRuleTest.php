<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\DeletionEventRecordingRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<DeletionEventRecordingRule> */
final class DeletionEventRecordingRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DeletionEventRecordingRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
        );
    }

    public function testForbidsManualRecordEntityDeletedCall(): void
    {
        $this->analyse([__DIR__ . '/../data/DeletionManualCall.php'], [
            [
                'Manual call to recordEntityDeleted() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\DeletionManualCall. Use $entityManager->remove($entity) instead; EventSourcingSubscriber records the deletion event automatically.',
                13,
            ],
        ]);
    }

    public function testAllowsEntityManagerRemove(): void
    {
        $this->analyse([__DIR__ . '/../data/DeletionValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }
}
