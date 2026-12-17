<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\NonBlankName;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredIndexNameRule;
use Doctrine\ORM\Mapping\Index;
use Doctrine\ORM\Mapping\UniqueConstraint;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

use function array_any;
use function array_filter;
use function array_map;
use function array_values;
use function in_array;
use function sprintf;

/** @extends RuleTestCase<RequiredIndexNameRule> */
#[CoversClass(RequiredIndexNameRule::class)]
#[CoversClass(NonBlankName::class)]
final class RequiredIndexNameRuleTest extends RuleTestCase
{
    private function acceptsString(ReflectionParameter $reflectionParameter): bool
    {
        $type = $reflectionParameter->getType();

        $types = match (true) {
            $type instanceof ReflectionNamedType => [$type],
            $type instanceof ReflectionUnionType => $type->getTypes(),
            default => [],
        };

        return array_any($types, $this->isStringType(...));
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredIndexNameRule();
    }

    private function isStringType(ReflectionNamedType|ReflectionIntersectionType $memberType): bool
    {
        return $memberType instanceof ReflectionNamedType
            && in_array($memberType->getName(), ['string', 'mixed'], true);
    }

    private function message(string $attribute): string
    {
        return sprintf(
            '#[%s] must declare a non-empty name;'
            . ' Doctrine otherwise autogenerates a hash-based one that changes with the table or columns.',
            $attribute,
        );
    }

    /** @return iterable<string, array{class-string}> */
    public static function provideAttributeClasses(): iterable
    {
        yield 'Index' => [Index::class];
        yield 'UniqueConstraint' => [UniqueConstraint::class];
    }

    #[TestDox('Missing and blank names are flagged')]
    public function testMissingAndBlankNamesAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnnamedIndexes.php'], [
            [$this->message('UniqueConstraint'), 12],
            [$this->message('Index'), 13],
            [$this->message('UniqueConstraint'), 14],
            [$this->message('Index'), 15],
            [$this->message('UniqueConstraint'), 16],
            [$this->message('Index'), 17],
            [$this->message('Index'), 18],
            [$this->message('Index'), 19],
        ]);
    }

    #[TestDox('Named indexes and constraints pass')]
    public function testNamedIndexesAndConstraintsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/NamedIndexes.php'], []);
    }

    /**
     * The rule takes any positional string argument as the name. That holds
     * only while `name` is the sole string parameter of both attributes, so a
     * Doctrine upgrade that adds another one must fail here, not in the field.
     *
     * @param class-string $attributeClass
     */
    #[DataProvider('provideAttributeClasses')]
    #[TestDox('Name is the only string parameter')]
    public function testNameIsTheOnlyStringParameter(string $attributeClass): void
    {
        $stringParameters = array_values(array_filter(
            new ReflectionMethod($attributeClass, '__construct')->getParameters(),
            $this->acceptsString(...),
        ));

        Assert::assertSame(
            ['name'],
            array_map(
                static fn (ReflectionParameter $reflectionParameter): string => $reflectionParameter->getName(),
                $stringParameters,
            ),
        );
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }
}
