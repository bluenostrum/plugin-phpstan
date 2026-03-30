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
        $this->analyse([__DIR__ . '/../data/CreateUserRequest.php'], []);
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
        $this->analyse([__DIR__ . '/../data/ForbiddenSuffixCommand.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\ForbiddenSuffixCommand' must not end with 'Command' suffix.",
                9,
            ],
        ]);
    }
}
