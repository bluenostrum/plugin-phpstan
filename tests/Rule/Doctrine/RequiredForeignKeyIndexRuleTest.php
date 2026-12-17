<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Doctrine;

use Bluenostrum\PhpStan\Rule\Doctrine\AttributeReader;
use Bluenostrum\PhpStan\Rule\Doctrine\RequiredForeignKeyIndexRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine\AuditedBase;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine\ReviewedBase;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<RequiredForeignKeyIndexRule> */
#[CoversClass(RequiredForeignKeyIndexRule::class)]
#[CoversClass(AttributeReader::class)]
final class RequiredForeignKeyIndexRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise adds an IDX_<hash> index on the join column'
        . ' that changes with the table or columns.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredForeignKeyIndexRule();
    }

    #[TestDox('Association inherited from another entity is checked on that entity only')]
    public function testAssociationInheritedFromAnotherEntityIsCheckedOnThatEntityOnly(): void
    {
        $editor = sprintf('$editor (inherited from %s)', ReviewedBase::class);

        $this->analyse([
            __DIR__ . '/../Fixture/Doctrine/ReviewedBase.php',
            __DIR__ . '/../Fixture/Doctrine/ReviewedEntity.php',
            __DIR__ . '/../Fixture/Doctrine/ReviewedChild.php',
        ], [
            [$this->unindexed('ManyToOne', $editor, "'editor_id'"), 9],
            [$this->unindexed('ManyToOne', '$reviewer', "'reviewer_id'"), 18],
            [$this->unindexed('ManyToOne', $editor, "'editor_id'"), 9],
            [$this->unindexed('ManyToOne', '$approver', "'approver_id'"), 13],
        ]);
    }

    #[TestDox('Every unindexed association is flagged among covered ones')]
    public function testEveryUnindexedAssociationIsFlaggedAmongCoveredOnes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/PartlyIndexedForeignKeys.php'], [
            [$this->unindexed('ManyToOne', '$courier', "'courier_id'"), 20],
            [$this->unindexed('OneToOne', '$driver', "'driver_id'"), 33],
        ]);
    }

    #[TestDox('Index declared on a mapped superclass covers the entity')]
    public function testIndexDeclaredOnAMappedSuperclassCoversTheEntity(): void
    {
        $this->analyse([
            __DIR__ . '/../Fixture/Doctrine/ApprovedBase.php',
            __DIR__ . '/../Fixture/Doctrine/ApprovedEntity.php',
        ], []);
    }

    #[TestDox('Indexed foreign keys pass')]
    public function testIndexedForeignKeysPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/IndexedForeignKeys.php'], []);
    }

    #[TestDox('Mapped superclass association is checked on the entity')]
    public function testMappedSuperclassAssociationIsCheckedOnTheEntity(): void
    {
        $base = __DIR__ . '/../Fixture/Doctrine/AuditedBase.php';

        $this->analyse([$base, __DIR__ . '/../Fixture/Doctrine/IndexedAudited.php'], []);

        $this->analyse([$base, __DIR__ . '/../Fixture/Doctrine/UnindexedAudited.php'], [
            [
                $this->unindexed(
                    'ManyToOne',
                    sprintf('$createdBy (inherited from %s)', AuditedBase::class),
                    "'created_by_id'",
                ),
                9,
            ],
        ]);
    }

    #[TestDox('Other attributes and homonyms are ignored')]
    public function testOtherAttributesAndHomonymsAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/OtherAttributes.php'], []);
    }

    #[TestDox('Unindexed foreign keys are flagged')]
    public function testUnindexedForeignKeysAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnindexedForeignKeys.php'], [
            [$this->unindexed('ManyToOne', '$order', "'order_id'"), 21],
            [$this->unindexed('ManyToOne', '$carrier', "'carrier_id'"), 24],
            [$this->unindexed('ManyToOne', '$origin', "'origin_id'"), 29],
            [$this->unindexed('ManyToOne', '$region', "'region_code', 'region_country'"), 34],
            [
                '#[JoinColumn] on $voucher must not set unique: true;'
                . ' declare a named #[UniqueConstraint] on the column instead.'
                . ' Doctrine otherwise adds a UNIQ_<hash> index that changes with the table or columns.',
                40,
            ],
            [$this->unindexed('ManyToOne', '$ledger', "'ledger_id'"), 45],
            [$this->unindexed('OneToOne', '$invoice', "'invoice_id'"), 50],
            [$this->unindexed('ManyToOne', '$parcel', "'parcel_id'"), 53],
            [$this->unindexed('ManyToOne', '$issuer', "'issuer_id'"), 57],
        ]);
    }

    #[TestDox('Mapping that cannot be read covers nothing and is not checked')]
    public function testUnreadableMappingCoversNothingAndIsNotChecked(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Doctrine/UnreadableForeignKeys.php'], [
            [$this->unindexed('ManyToOne', '$owner', "'owner_id'"), 30],
        ]);
    }

    private function unindexed(string $association, string $property, string $columns): string
    {
        return sprintf(
            '#[%s] on %s needs a declared index: add an #[Index] or #[UniqueConstraint]'
            . ' to the entity whose columns start with %s.',
            $association,
            $property,
            $columns,
        ) . self::REASON;
    }
}
