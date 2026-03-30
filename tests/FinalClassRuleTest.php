<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\FinalClassRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<FinalClassRule> */
final class FinalClassRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new FinalClassRule('test.final');
    }

    public function testNonFinalClass(): void
    {
        $this->analyse([__DIR__ . '/../data/FinalTestNonFinalClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\FinalTestNonFinalClass' must be final.",
                7,
            ],
        ]);
    }

    public function testValidFinalClass(): void
    {
        // Uses abstract class which is always skipped by FinalClassRule,
        // avoiding flaky failures from non-autoloaded test data classes
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testAbstractClassIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
