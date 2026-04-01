<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\EventHandlerRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EventHandlerRule> */
final class EventHandlerRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new EventHandlerRule();
    }

    public function testIgnoresNonEventHandlerClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalEventHandler(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/NonFinalEventHandler.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalEventHandler' must be final.",
                11,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalEventHandler' must be readonly.",
                11,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalEventHandler' must not end with 'EventHandler' suffix.",
                11,
            ],
        ]);
    }

    public function testReportsForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/BadSuffixEventHandler.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\BadSuffixEventHandler' must not end with 'EventHandler' suffix.",
                11,
            ],
        ]);
    }
}
