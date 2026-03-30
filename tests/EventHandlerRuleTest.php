<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\EventHandlerRule;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EventHandlerRule> */
final class EventHandlerRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EventHandlerRule();
    }

    public function testConstructor(): void
    {
        $eventHandlerRule = new EventHandlerRule();
        self::assertInstanceOf(EventHandlerRule::class, $eventHandlerRule);
    }

    public function testGetNodeType(): void
    {
        $eventHandlerRule = new EventHandlerRule();
        self::assertSame(InClassNode::class, $eventHandlerRule->getNodeType());
    }

    public function testIgnoresNonEventHandlerClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalEventHandler(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalEventHandler.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEventHandler' must be final.",
                11,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEventHandler' must be readonly.",
                11,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEventHandler' must not end with 'EventHandler' suffix.",
                11,
            ],
        ]);
    }
}
