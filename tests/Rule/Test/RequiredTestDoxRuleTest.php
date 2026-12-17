<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Test;

use Bluenostrum\PhpStan\Rule\Test\RequiredTestDoxRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<RequiredTestDoxRule> */
#[CoversClass(RequiredTestDoxRule::class)]
final class RequiredTestDoxRuleTest extends RuleTestCase
{
    private function blank(string $methodName): string
    {
        return sprintf(
            '#[TestDox] on %s() must carry a non-empty sentence describing the scenario.',
            $methodName,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredTestDoxRule();
    }

    private function missing(string $methodName): string
    {
        return sprintf(
            'Test method %s() must declare #[TestDox] with a sentence describing the scenario.',
            $methodName,
        );
    }

    #[TestDox('Abstract test cases are checked but abstract methods are not')]
    public function testAbstractTestCasesAreCheckedButAbstractMethodsAreNot(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/TestDox/SharedTestCase.php'],
            [
                [$this->missing('testSharedWithoutTestDox'), 22],
            ],
        );
    }

    #[TestDox('Classes outside the test case hierarchy are ignored')]
    public function testClassesOutsideTheTestCaseHierarchyAreIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/TestDox/NotATestCase.php'],
            [],
        );
    }

    #[TestDox('Test methods without a sentence are flagged')]
    public function testTestMethodsWithoutASentenceAreFlagged(): void
    {
        // A literal, a constant and a placeholder sentence pass; helpers,
        // providers and non-public methods are not tests; the class-level
        // attribute does not stand in for the method-level one.
        $this->analyse(
            [__DIR__ . '/../Fixture/TestDox/RequiredTestDoxFixtureTest.php'],
            [
                [$this->missing('testWithoutTestDox'), 26],
                [$this->missing('attributeMarkedWithoutTestDox'), 33],
                [$this->blank('testWithEmptySentence'), 40],
                [$this->blank('testWithBlankSentence'), 47],
                [$this->blank('testWithoutSentence'), 95],
                [$this->blank('testWithUnresolvedSentence'), 102],
            ],
        );
    }
}
