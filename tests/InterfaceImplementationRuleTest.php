<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\Core\Cqrs\Message;
use bluenostrum\PhpStan\Rule\InterfaceImplementationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<InterfaceImplementationRule> */
final class InterfaceImplementationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new InterfaceImplementationRule(
            patternToInterfaces: [
                '/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\NonFinal/' => Message::class,
            ],
        );
    }

    public function testPassesWhenInterfaceIsImplemented(): void
    {
        // NonFinalMessage implements Message
        $this->analyse([__DIR__ . '/../data/NonFinalMessage.php'], []);
    }

    public function testFailsWhenInterfaceIsNotImplemented(): void
    {
        // NonFinalClass does NOT implement Message
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], [
            [
                'Class bluenostrum\PhpStan\Tests\Rule\Data\NonFinalClass must implement bluenostrum\Core\Cqrs\Message',
                7,
            ],
        ]);
    }

    public function testIgnoresAbstractClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testIgnoresClassesNotMatchingPatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidFinalClass.php'], []);
    }
}
