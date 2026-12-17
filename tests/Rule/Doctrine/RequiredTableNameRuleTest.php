<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NonBlankName;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredTableNameRule;
use Doctrine\ORM\Mapping\Table;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

/** @extends RuleTestCase<RequiredTableNameRule> */
#[CoversClass(RequiredTableNameRule::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(NonBlankName::class)]
final class RequiredTableNameRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise derives the table name from the class name,'
        . ' which a rename or a move changes silently.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredTableNameRule();
    }

    #[TestDox('A missing, blank or null table name is flagged')]
    public function testMissingAndBlankTableNamesAreFlagged(): void
    {
        $missing = '#[Entity] must be paired with a #[Table] declaring a non-empty name;' . self::REASON;

        $blank = '#[Table] must declare a non-empty name;' . self::REASON;

        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnnamedTables.php'], [
            [$missing, 11],
            [$blank, 17],
            [$blank, 23],
            [$blank, 29],
            [$blank, 35],
            [$missing, 40],
            [$blank, 46],
            [$missing, 51],
        ]);
    }

    #[TestDox('Named tables, single-table children, mapped superclasses and plain classes pass')]
    public function testNamedTablesPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/NamedTables.php'], []);
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }

    /** `name` is read by name or as the first positional argument: pin it against the installed ORM. */
    #[TestDox('Table name is the first parameter')]
    public function testTableNameIsTheFirstParameter(): void
    {
        $parameters = new ReflectionMethod(Table::class, '__construct')->getParameters();

        Assert::assertArrayHasKey(0, $parameters);

        Assert::assertSame('name', $parameters[0]->getName());
    }
}
