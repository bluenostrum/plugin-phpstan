<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\NoOwningOneToOneRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoOwningOneToOneRule> */
#[CoversClass(NoOwningOneToOneRule::class)]
#[CoversClass(AttributeReader::class)]
final class NoOwningOneToOneRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoOwningOneToOneRule();
    }

    private function message(string $attribute, string $property, string $column): string
    {
        return sprintf(
            '#[%s] on %s owns a single join column that no declared #[UniqueConstraint] spans,'
            . ' so Doctrine backs it with a UNIQ_<hash> index it names itself;'
            . " declare a named #[UniqueConstraint] on '%s' alone, or map it as #[ManyToOne] under one.",
            $attribute,
            $property,
            $column,
        );
    }

    #[TestDox('Inverse identifier and composite one-to-ones pass')]
    public function testInverseIdentifierAndCompositeOneToOnesPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OneToOneSides.php'], []);
    }

    #[TestDox('One-to-ones spanned by a declared unique constraint pass')]
    public function testOneToOnesSpannedByADeclaredUniqueConstraintPass(): void
    {
        $this->analyse([
            __DIR__ . '/../Fixture/Doctrine/CoveredOneToOne.php',
            __DIR__ . '/../Fixture/Doctrine/CoveredOneToOneBase.php',
        ], []);
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }

    #[TestDox('Owning single column one-to-ones without a spanning constraint are flagged')]
    public function testOwningSingleColumnOneToOnesWithoutASpanningConstraintAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OwningOneToOne.php'], [
            [$this->message('OneToOne', '$settings', 'settings_id'), 27],
            [$this->message('onetoone', '$avatar', 'avatar_id'), 31],
            [$this->message('OneToOne', '$cover', 'cover_id'), 36],
            [$this->message('OneToOne', '$twin', 'twin_id'), 39],
            [$this->message('OneToOne', '$twin', 'twin_id'), 40],
            [$this->message('OneToOne', '$banner', 'banner_id'), 45],
        ]);
    }
}
