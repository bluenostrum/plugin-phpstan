<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\TransactionBoundaryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<TransactionBoundaryRule> */
final class TransactionBoundaryRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new TransactionBoundaryRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsEntityManagerFlush(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/TransactionManualFlush.php'], [
            [
                'Direct call to EntityManagerInterface->flush() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\TransactionManualFlush. Transaction management should be handled by TransactionMiddleware.',
                18,
            ],
        ]);
    }

    public function testForbidsConnectionBeginTransactionAndCommit(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/TransactionManualBegin.php'], [
            [
                'Direct call to Connection->beginTransaction() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\TransactionManualBegin. Transaction management should be handled by TransactionMiddleware.',
                18,
            ],
            [
                'Direct call to Connection->commit() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\Configurable\TransactionManualBegin. Transaction management should be handled by TransactionMiddleware.',
                19,
            ],
        ]);
    }

    public function testAllowsNonForbiddenMethods(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/TransactionValidUsage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedTransactionUsage.php'], []);
    }
}
