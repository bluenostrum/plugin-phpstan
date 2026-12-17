<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NonBlankName;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredForeignKeyNameRule;
use Composer\InstalledVersions;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\JoinTable;
use Doctrine\ORM\Mapping\ManyToMany;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToOne;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

use function sprintf;
use function version_compare;

/** @extends RuleTestCase<RequiredForeignKeyNameRule> */
#[CoversClass(RequiredForeignKeyNameRule::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(NonBlankName::class)]
final class RequiredForeignKeyNameRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise autogenerates a hash-based FK_ name'
        . ' that changes with the table or columns.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredForeignKeyNameRule();
    }

    private function missingJoinColumn(string $association, string $property): string
    {
        return sprintf(
            '#[%s] on %s must declare a #[JoinColumn] with a non-empty foreignKeyName;',
            $association,
            $property,
        ) . self::REASON;
    }

    private function missingJoinTable(string $property): string
    {
        return sprintf(
            '#[ManyToMany] on %s owns the association and must declare a #[JoinTable]'
            . ' with a non-empty foreignKeyName and inverseForeignKeyName;',
            $property,
        ) . self::REASON;
    }

    /** @return iterable<string, array{class-string, string, int}> */
    public static function provideParameters(): iterable
    {
        yield 'JoinColumn foreignKeyName' => [JoinColumn::class, 'foreignKeyName', 8];
        yield 'JoinTable foreignKeyName' => [JoinTable::class, 'foreignKeyName', 4];
        yield 'JoinTable inverseForeignKeyName' => [JoinTable::class, 'inverseForeignKeyName', 5];
        yield 'JoinTable joinColumns' => [JoinTable::class, 'joinColumns', 2];
        yield 'JoinTable inverseJoinColumns' => [JoinTable::class, 'inverseJoinColumns', 3];
        yield 'ManyToMany mappedBy' => [ManyToMany::class, 'mappedBy', 1];
        yield 'ManyToOne cascade, where the others take mappedBy' => [ManyToOne::class, 'cascade', 1];
        yield 'OneToOne mappedBy' => [OneToOne::class, 'mappedBy', 1];
    }

    #[TestDox('Missing and blank names are flagged')]
    public function testMissingAndBlankNamesAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnnamedForeignKeys.php'], [
            [$this->missingJoinColumn('ManyToOne', '$order'), 16],
            [$this->unnamedJoinColumn('$carrier'), 20],
            [$this->unnamedJoinColumn('$origin'), 24],
            [$this->unnamedJoinColumn('$destination'), 28],
            [$this->unnamedJoinColumn('$region'), 32],
            [$this->missingJoinColumn('OneToOne', '$invoice'), 36],
            [$this->missingJoinColumn('OneToOne', '$label'), 39],
            [$this->missingJoinTable('$tags'), 43],
            [$this->unnamedJoinTable('$labels', 'foreignKeyName', 'joinColumns'), 48],
            [$this->unnamedJoinTable('$labels', 'inverseForeignKeyName', 'inverseJoinColumns'), 48],
            [$this->unnamedJoinTable('$boxes', 'inverseForeignKeyName', 'inverseJoinColumns'), 53],
            [$this->unnamedJoinTable('$pallets', 'foreignKeyName', 'joinColumns'), 58],
            [$this->missingJoinColumn('ManyToOne', '$parcel'), 65],
            [$this->missingJoinColumn('ManyToOne', '$warehouse'), 69],
        ]);
    }

    #[TestDox('Named foreign keys and inverse sides pass')]
    public function testNamedForeignKeysAndInverseSidesPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/NamedForeignKeys.php'], []);
    }

    /**
     * `foreignKeyName` does not exist in ORM 2, so the rule cannot be satisfied
     * there: ORM 3 is the floor, and the fixtures assume it.
     */
    #[TestDox('ORM 3 is the oldest version the rule supports')]
    public function testOrmThreeIsTheFloor(): void
    {
        $version = InstalledVersions::getVersion('doctrine/orm');

        Assert::assertNotNull($version);

        Assert::assertTrue(version_compare($version, '3.0.0', '>='), sprintf('doctrine/orm %s is below 3.0', $version));
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }

    /**
     * The rule reads the names by named argument and `mappedBy` by name or as
     * the second positional argument. Pin those parameters against the
     * installed ORM so a Doctrine upgrade that moves or renames one fails
     * here, not in the field.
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

    private function unnamedJoinColumn(string $property): string
    {
        return sprintf(
            '#[JoinColumn] on %s must declare a non-empty foreignKeyName on one of its join columns;',
            $property,
        ) . self::REASON;
    }

    private function unnamedJoinTable(string $property, string $name, string $columns): string
    {
        return sprintf(
            '#[JoinTable] on %s must declare a non-empty %s, on the attribute or on one of its %s;',
            $property,
            $name,
            $columns,
        ) . self::REASON;
    }
}
