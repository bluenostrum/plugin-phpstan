<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\ForbiddenSuffixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<ForbiddenSuffixRule> */
#[CoversClass(ForbiddenSuffixRule::class)]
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

    #[TestDox('A class ending in a forbidden suffix is reported')]
    public function testForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/BadSuffix.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\BadSuffix'"
                    . " must not end with 'Suffix' suffix.",
                7,
            ],
        ]);
    }

    #[TestDox('Interface ignored')]
    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('Miscased suffixes are flagged')]
    public function testMiscasedSuffixesAreFlagged(): void
    {
        $prefix = 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\MiscasedSuffix\\';

        $this->analyse([__DIR__ . '/../Fixture/MiscasedSuffix/MiscasedSuffixFixture.php'], [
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

    #[TestDox('A class without a forbidden suffix passes')]
    public function testNoForbiddenSuffixFound(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ValidFinalClass.php'], []);
    }

    #[TestDox('Trait ignored')]
    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('A class whose name merely contains the suffix passes')]
    public function testValidClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/SuffixedClass.php'], []);
    }
}
