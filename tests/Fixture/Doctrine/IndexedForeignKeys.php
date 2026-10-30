<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// Every owning association leads a declared index, a unique constraint or
// the primary key; inverse sides and collections own no column.
#[ORM\Entity]
#[ORM\Table(name: 'invoices')]
#[ORM\Index(name: 'idx_invoices_customer_placed', columns: ['customer_id', 'placed_at'])]
#[ORM\UniqueConstraint(name: 'uniq_invoices_supplier', columns: ['supplier_id'])]
#[ORM\Index(name: 'idx_invoices_shipping_address', columns: ['shipping_address_id'])]
#[ORM\Index(name: 'idx_invoices_warehouse', fields: ['warehouse'])]
#[ORM\Index(name: 'idx_invoices_region', columns: ['region_code', 'region_country', 'status'])]
#[orm\index('idx_invoices_carrier', [IndexedForeignKeys::CARRIER_COLUMN])]
#[ORM\Index(name: 'idx_invoices_issuer', columns: ['`issuer_id`'])]
final class IndexedForeignKeys
{
    public const string CARRIER_COLUMN = 'carrier_id';

    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'order_id', foreignKeyName: 'fk_invoices_order')]
    public IndexedForeignKeys|null $order = null;

    #[ORM\Id]
    #[ORM\Column]
    public int $sequence = 0;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'customer_id', foreignKeyName: 'fk_invoices_customer')]
    public IndexedForeignKeys|null $customer = null;

    // No join column: the default name is supplier_id, covered by a unique constraint.
    #[ORM\ManyToOne]
    public IndexedForeignKeys|null $supplier = null;

    // The underscore naming strategy spells the default name shipping_address_id.
    #[ORM\OneToOne(inversedBy: 'invoice')]
    #[ORM\JoinColumn(foreignKeyName: 'fk_invoices_shipping_address')]
    public IndexedForeignKeys|null $shippingAddress = null;

    #[ORM\ManyToOne]
    public IndexedForeignKeys|null $warehouse = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country', foreignKeyName: 'fk_invoices_region')]
    public IndexedForeignKeys|null $region = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(IndexedForeignKeys::CARRIER_COLUMN, foreignKeyName: 'fk_invoices_carrier')]
    public IndexedForeignKeys|null $carrier = null;

    #[ORM\OneToOne(mappedBy: 'shippingAddress')]
    public IndexedForeignKeys|null $invoice = null;

    #[ORM\OneToOne(IndexedForeignKeys::class, 'shippingAddress')]
    public IndexedForeignKeys|null $positionalInverse = null;

    /** @var list<IndexedForeignKeys> */
    #[ORM\OneToMany(targetEntity: IndexedForeignKeys::class, mappedBy: 'customer')]
    public array $invoices = [];

    /** @var list<IndexedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: IndexedForeignKeys::class)]
    #[ORM\JoinTable(name: 'invoice_tag', foreignKeyName: 'fk_invoice_tag_invoice', inverseForeignKeyName: 'fk_invoice_tag_tag')]
    public array $tags = [];

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'issuer_id', foreignKeyName: 'fk_invoices_issuer')]
        public IndexedForeignKeys|null $issuer = null,
    ) {
    }
}
