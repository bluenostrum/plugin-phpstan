<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\Core\Cqrs\Message;
use bluenostrum\PhpStan\Rule\InterfaceImplementationRule;
use bluenostrum\PhpStan\Tests\Rule\Data\TestInterface;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<InterfaceImplementationRule> */
final class InterfaceImplementationRuleTest extends RuleTestCase
{
    private bool $useMultipleInterfaces = false;

    protected function getRule(): Rule
    {
        if ($this->useMultipleInterfaces) {
            return new InterfaceImplementationRule(
                patternToInterfaces: [
                    '/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\(Implements|DoesNotImplement)/' => [
                        Message::class,
                        TestInterface::class,
                    ],
                ],
            );
        }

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

    public function testMultipleInterfacesPassesWhenOneIsImplemented(): void
    {
        $this->useMultipleInterfaces = true;

        // ImplementsTestInterface implements TestInterface (one of the required interfaces)
        $this->analyse([__DIR__ . '/../data/ImplementsTestInterface.php'], []);
    }

    public function testMultipleInterfacesFailsWhenNoneImplemented(): void
    {
        $this->useMultipleInterfaces = true;

        // DoesNotImplementTestInterface implements neither Message nor TestInterface
        $this->analyse([__DIR__ . '/../data/DoesNotImplementTestInterface.php'], [
            [
                'Class bluenostrum\PhpStan\Tests\Rule\Data\DoesNotImplementTestInterface must implement one of: bluenostrum\Core\Cqrs\Message, bluenostrum\PhpStan\Tests\Rule\Data\TestInterface',
                7,
            ],
        ]);
    }
}
