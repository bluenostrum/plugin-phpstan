<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoOwningOneToOneRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<NoOwningOneToOneRule> */
final class NoOwningOneToOneRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoOwningOneToOneRule();
    }

    public function testInverseIdentifierAndCompositeOneToOnesPass(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OneToOneSides.php'], []);
    }

    public function testOneToOnesSpannedByADeclaredUniqueConstraintPass(): void
    {
        $this->analyse([
            __DIR__ . '/../data/Doctrine/CoveredOneToOne.php',
            __DIR__ . '/../data/Doctrine/CoveredOneToOneBase.php',
        ], []);
    }

    public function testOwningSingleColumnOneToOnesWithoutASpanningConstraintAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OwningOneToOne.php'], [
            [$this->message('OneToOne', '$settings', 'settings_id'), 24],
            [$this->message('onetoone', '$avatar', 'avatar_id'), 28],
            [$this->message('OneToOne', '$cover', 'cover_id'), 33],
            [$this->message('OneToOne', '$banner', 'banner_id'), 38],
        ]);
    }

    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/OtherAttributes.php'], []);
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
}
