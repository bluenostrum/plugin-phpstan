<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\RequiredForeignKeyIndexRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\Doctrine\AuditedBase;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<RequiredForeignKeyIndexRule> */
#[CoversClass(RequiredForeignKeyIndexRule::class)]
final class RequiredForeignKeyIndexRuleTest extends RuleTestCase
{
    private const string REASON = ' Doctrine otherwise adds an IDX_<hash> index on the join column'
        . ' that changes with the table or columns.';

    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredForeignKeyIndexRule();
    }

    #[TestDox('Indexed foreign keys pass')]
    public function testIndexedForeignKeysPass(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/IndexedForeignKeys.php'], []);
    }

    #[TestDox('Mapped superclass association is checked on the entity')]
    public function testMappedSuperclassAssociationIsCheckedOnTheEntity(): void
    {
        $base = __DIR__ . '/../data/Doctrine/AuditedBase.php';

        $this->analyse([$base, __DIR__ . '/../data/Doctrine/IndexedAudited.php'], []);
        $this->analyse([$base, __DIR__ . '/../data/Doctrine/UnindexedAudited.php'], [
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
        $this->analyse([__DIR__ . '/../data/Doctrine/OtherAttributes.php'], []);
    }

    #[TestDox('Unindexed foreign keys are flagged')]
    public function testUnindexedForeignKeysAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../data/Doctrine/UnindexedForeignKeys.php'], [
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
            [$this->unindexed('ManyToOne', '$issuer', "'issuer_id'"), 54],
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
