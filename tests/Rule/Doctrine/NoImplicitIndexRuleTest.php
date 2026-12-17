<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NoImplicitIndexRule;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Table;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

use function sprintf;

/** @extends RuleTestCase<NoImplicitIndexRule> */
#[CoversClass(NoImplicitIndexRule::class)]
#[CoversClass(AttributeReader::class)]
final class NoImplicitIndexRuleTest extends RuleTestCase
{
    private function column(string $attribute): string
    {
        return sprintf(
            '#[%s] must not set unique: true; declare a named #[UniqueConstraint] on the column instead.'
            . ' Doctrine otherwise adds a UNIQ_<hash> index that changes with the table or columns.',
            $attribute,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoImplicitIndexRule();
    }

    /** @return iterable<string, array{class-string, string, int}> */
    public static function provideParameters(): iterable
    {
        yield 'Column unique' => [Column::class, 'unique', 5];
        yield 'Table indexes' => [Table::class, 'indexes', 2];
        yield 'Table uniqueConstraints' => [Table::class, 'uniqueConstraints', 3];
    }

    private function table(string $parameter): string
    {
        return sprintf(
            '#[Table] must not declare %s; declare #[Index] and #[UniqueConstraint] on the class instead,'
            . ' where the index name rules can see them.',
            $parameter,
        );
    }

    #[TestDox('Class-level declarations pass')]
    public function testClassLevelDeclarationsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/ExplicitIndexes.php'], []);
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

    #[TestDox('Unique flags and table index parameters are flagged')]
    public function testUniqueFlagsAndTableIndexParametersAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/ImplicitIndexes.php'], [
            [$this->table('indexes'), 10],
            [$this->table('uniqueConstraints'), 10],
            [$this->column('Column'), 23],
            [$this->column('Column'), 26],
            [$this->column('column'), 29],
            [$this->table('indexes'), 34],
            [$this->table('uniqueConstraints'), 43],
        ]);
    }
}
