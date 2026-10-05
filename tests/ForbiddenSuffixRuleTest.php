<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ForbiddenSuffixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ForbiddenSuffixRule> */
final class ForbiddenSuffixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        // 'EventHandler' precedes 'Handler' so the more specific suffix is
        // reported; 'EXCEPTION' is deliberately miscased configuration.
        return new ForbiddenSuffixRule(
            [
                'Suffix',
                'EventHandler',
                'Handler',
                'Command',
                'Query',
                'Message',
                'Event',
                'Result',
                'EXCEPTION',
            ],
            'test.suffix',
        );
    }

    public function testMiscasedSuffixesAreFlagged(): void
    {
        $prefix = 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\MiscasedSuffix\\';

        $this->analyse([__DIR__ . '/../data/MiscasedSuffix/MiscasedSuffixFixture.php'], [
            ["Class '" . $prefix . "CreateUserHANDLER' must not end with 'Handler' suffix.", 8],
            ["Class '" . $prefix . "CreateUserCOMMAND' must not end with 'Command' suffix.", 12],
            ["Class '" . $prefix . "FindUserquery' must not end with 'Query' suffix.", 16],
            ["Class '" . $prefix . "UserCreatedMeSsAgE' must not end with 'Message' suffix.", 20],
            ["Class '" . $prefix . "UserCreatedEVENT' must not end with 'Event' suffix.", 24],
            ["Class '" . $prefix . "SendWelcomeEmailEventhandler' must not end with 'EventHandler' suffix.", 28],
            ["Class '" . $prefix . "UserListRESULT' must not end with 'Result' suffix.", 32],
            ["Class '" . $prefix . "UserNotFoundexception' must not end with 'EXCEPTION' suffix.", 36],
        ]);
    }

    public function testForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/BadSuffix.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\BadSuffix' must not end with 'Suffix' suffix.",
                7,
            ],
        ]);
    }

    public function testValidClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/SuffixedClass.php'], []);
    }

    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }

    public function testNoForbiddenSuffixFound(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidFinalClass.php'], []);
    }
}
