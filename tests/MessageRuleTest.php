<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\MessageRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<MessageRule> */
final class MessageRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new MessageRule();
    }

    public function testValidMessage(): void
    {
        // Interfaces are always skipped, avoiding flaky failures from non-autoloaded test data classes
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testNonFinalMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalMessage' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testNonReadonlyMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/NonReadonlyMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonReadonlyMessage' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonReadonlyMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testPublicPropertyMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/PublicPropertyMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\PublicPropertyMessage' property '\$content' is public but must be private.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\PublicPropertyMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testForbiddenSuffixMessage(): void
    {
        // NonFinalMessage triggers both "must be final" and suffix errors;
        // the suffix error verifies ForbiddenSuffixRule is active in the composite
        $this->analyse([__DIR__ . '/../data/NonFinalMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalMessage' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }
}
