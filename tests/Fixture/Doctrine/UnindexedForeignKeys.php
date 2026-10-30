<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'receipts')]
#[ORM\Index(name: 'idx_receipts_status', columns: ['status'])]
#[ORM\Index(name: 'idx_receipts_status_origin', columns: ['status', 'origin_id'])]
#[ORM\Index(name: 'idx_receipts_region_code', columns: ['region_code'])]
#[ORM\UniqueConstraint(name: 'uniq_receipts_voucher', columns: ['voucher_id'])]
final class UnindexedForeignKeys
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\ManyToOne]
    public UnindexedForeignKeys|null $order = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'carrier_id', foreignKeyName: 'fk_receipts_carrier')]
    public UnindexedForeignKeys|null $carrier = null;

    // Present in an index, but not as its first column.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'origin_id', foreignKeyName: 'fk_receipts_origin')]
    public UnindexedForeignKeys|null $origin = null;

    // The index covers the first join column only.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country', foreignKeyName: 'fk_receipts_region')]
    public UnindexedForeignKeys|null $region = null;

    // unique: true adds a UNIQ_ hash even next to the declared constraint.
    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'voucher_id', unique: true, foreignKeyName: 'fk_receipts_voucher')]
    public UnindexedForeignKeys|null $voucher = null;

    // Second identifier: the primary key does not start with it.
    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'ledger_id', foreignKeyName: 'fk_receipts_ledger')]
    public UnindexedForeignKeys|null $ledger = null;

    #[ORM\OneToOne(inversedBy: 'receipt')]
    public UnindexedForeignKeys|null $invoice = null;

    #[ORM\ManyToOne(UnindexedForeignKeys::class, ['persist'])]
    public UnindexedForeignKeys|null $parcel = null;

    public function __construct(
        #[ORM\ManyToOne]
        public UnindexedForeignKeys|null $issuer = null,
    ) {
    }
}
