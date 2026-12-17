<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NonBlankName;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredJoinTableNameRule;
use Doctrine\ORM\Mapping\JoinTable;
use Doctrine\ORM\Mapping\ManyToMany;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

use function sprintf;

/** @extends RuleTestCase<RequiredJoinTableNameRule> */
#[CoversClass(RequiredJoinTableNameRule::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(NonBlankName::class)]
final class RequiredJoinTableNameRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise derives the join table name from the two table names,'
        . ' which a rename of either changes silently.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredJoinTableNameRule();
    }

    private function missing(string $property): string
    {
        return sprintf(
            '#[ManyToMany] on %s owns the association and must declare a #[JoinTable] with a non-empty name;',
            $property,
        ) . self::REASON;
    }

    /** @return iterable<string, array{class-string, string, int}> */
    public static function provideParameters(): iterable
    {
        yield 'JoinTable name' => [JoinTable::class, 'name', 0];
        yield 'ManyToMany mappedBy' => [ManyToMany::class, 'mappedBy', 1];
    }

    #[TestDox('A missing or blank join table name is flagged')]
    public function testMissingAndBlankNamesAreFlagged(): void
    {
        $blank = static fn (string $property): string => sprintf(
            '#[JoinTable] on %s must declare a non-empty name;',
            $property,
        ) . self::REASON;

        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnnamedJoinTables.php'], [
            [$this->missing('$tags'), 14],
            [$blank('$bare'), 19],
            [$blank('$blank'), 24],
            [$this->missing('$nullMappedBy'), 28],
            [$blank('$schemaOnly'), 33],
            [$this->missing('$promoted'), 38],
        ]);
    }

    #[TestDox('Named join tables and inverse sides pass')]
    public function testNamedJoinTablesPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/NamedJoinTables.php'], []);
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }

    /**
     * Pin the positions the rule reads positional arguments from against the
     * installed ORM.
     *
     * @param class-string $attributeClass
     */
    #[DataProvider('provideParameters')]
    #[TestDox('Parameter is where the rule expects it')]
    public function testParameterIsWhereTheRuleExpectsIt(string $attributeClass, string $parameter, int $position): void
    {
        $parameters = new ReflectionMethod($attributeClass, '__construct')->getParameters();

        Assert::assertArrayHasKey($position, $parameters);

        Assert::assertSame($parameter, $parameters[$position]->getName());
    }
}
