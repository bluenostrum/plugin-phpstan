<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\Core\Cqrs\Message;
use bluenostrum\PhpStan\Rule\FinalClassRule;
use bluenostrum\PhpStan\Rule\InterfaceConstraintRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<InterfaceConstraintRule> */
final class InterfaceConstraintRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        $finalClassRule = new FinalClassRule('test.final');

        return new InterfaceConstraintRule($finalClassRule, Message::class);
    }

    public function testAppliesRuleToClassImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NonFinalMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\NonFinalMessage' must be final.",
                9,
            ],
        ]);
    }

    public function testIgnoresClassNotImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testIgnoresInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/TestInterface.php'], []);
    }

    public function testIgnoresTrait(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
