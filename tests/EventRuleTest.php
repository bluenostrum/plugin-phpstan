<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\EventRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EventRule> */
final class EventRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EventRule();
    }

    public function testValidUserCreated(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidUserCreated.php'], []);
    }

    public function testIgnoresNonEventClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testNonFinalEvent(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalEvent.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEvent' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEvent' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalEvent' must not end with 'Event' suffix.",
                9,
            ],
        ]);
    }
}
