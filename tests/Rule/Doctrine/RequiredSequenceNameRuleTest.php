<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NonBlankName;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredSequenceNameRule;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionMethod;

use function sprintf;

/** @extends RuleTestCase<RequiredSequenceNameRule> */
#[CoversClass(RequiredSequenceNameRule::class)]
#[CoversClass(AttributeReader::class)]
#[CoversClass(NonBlankName::class)]
final class RequiredSequenceNameRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise derives the sequence name from the table and the column,'
        . ' which a rename of either changes silently.';

    private function generator(string $property): string
    {
        return sprintf('#[SequenceGenerator] on %s must declare a non-empty sequenceName;', $property) . self::REASON;
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredSequenceNameRule();
    }

    /** @return iterable<string, array{class-string, string, int}> */
    public static function provideParameters(): iterable
    {
        yield 'GeneratedValue strategy' => [GeneratedValue::class, 'strategy', 0];
        yield 'SequenceGenerator sequenceName' => [SequenceGenerator::class, 'sequenceName', 0];
    }

    #[TestDox('Named sequences and the other strategies pass')]
    public function testNamedSequencesPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/NamedSequences.php'], []);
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

    #[TestDox('A sequence without a generator, or a generator without a name, is flagged')]
    public function testUnnamedSequencesAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnnamedSequences.php'], [
            [$this->unpaired('$implicit'), 14],
            [$this->unpaired('$miscased'), 17],
            [$this->generator('$bare'), 21],
            [$this->generator('$blank'), 25],
            [$this->generator('$generatorOnly'), 28],
        ]);
    }

    private function unpaired(string $property): string
    {
        return sprintf(
            '#[GeneratedValue] with the SEQUENCE strategy on %s must be paired with a #[SequenceGenerator]'
            . ' declaring a non-empty sequenceName;',
            $property,
        ) . self::REASON;
    }
}
