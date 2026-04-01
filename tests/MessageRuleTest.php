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
        $this->analyse([__DIR__ . '/../data/Composed/CreateUserRequest.php'], []);
    }

    public function testNonFinalMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NonFinalMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\NonFinalMessage' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\NonFinalMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testNonReadonlyMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/NonReadonlyMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonReadonlyMessage' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonReadonlyMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testPublicPropertyMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/PublicPropertyMessage.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\PublicPropertyMessage' property '\$content' is public but must be private.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\PublicPropertyMessage' must not end with 'Message' suffix.",
                9,
            ],
        ]);
    }

    public function testForbiddenSuffixMessage(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/ForbiddenSuffixCommand.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\ForbiddenSuffixCommand' must not end with 'Command' suffix.",
                9,
            ],
        ]);
    }
}
