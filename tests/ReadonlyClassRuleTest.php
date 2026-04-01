<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ReadonlyClassRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ReadonlyClassRule> */
final class ReadonlyClassRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ReadonlyClassRule('test.readonly');
    }

    public function testNonReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/ReadonlyTestNonReadonlyClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\ReadonlyTestNonReadonlyClass' must be readonly.",
                7,
            ],
        ]);
    }

    public function testValidReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/ReadonlyTestValidClass.php'], []);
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
