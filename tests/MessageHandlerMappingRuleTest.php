<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\MessageHandlerMappingRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function dirname;

/** @extends RuleTestCase<MessageHandlerMappingRule> */
final class MessageHandlerMappingRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new MessageHandlerMappingRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\Message\\\\/'],
            sourceSegment: '/Message/',
            handlerSegment: '/MessageHandler/',
            identifier: 'bluenostrum.test.missingHandler',
            messageTypeLabel: 'Message',
        );
    }

    public function testReportsMissingHandler(): void
    {
        $this->analyse([__DIR__ . '/../data/Message/TestMessage.php'], [
            [
                'Message class bluenostrum\PhpStan\Tests\Rule\Data\Message\TestMessage must have a corresponding MessageHandler at ' . dirname(__DIR__) . '/data/MessageHandler/TestMessage.php',
                7,
            ],
        ]);
    }

    public function testPassesWhenHandlerExists(): void
    {
        $this->analyse([__DIR__ . '/../data/Message/WithHandler.php'], []);
    }

    public function testIgnoresAbstractClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/Message/AbstractMessage.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidFinalClass.php'], []);
    }
}
