<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\CompositeRule;
use bluenostrum\PhpStan\Rule\FinalClassRule;
use bluenostrum\PhpStan\Rule\ReadonlyClassRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<CompositeRule> */
final class CompositeRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new CompositeRule([
            new FinalClassRule('test.final'),
            new ReadonlyClassRule('test.readonly'),
        ]);
    }

    public function testCombinesMultipleRuleErrors(): void
    {
        $this->analyse([__DIR__ . '/../data/CompositeTestNonFinalClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\CompositeTestNonFinalClass' must be final.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\CompositeTestNonFinalClass' must be readonly.",
                7,
            ],
        ]);
    }

    public function testValidClass(): void
    {
        // Interfaces and traits are always skipped by FinalClassRule and ReadonlyClassRule
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }
}
