<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\JoinTable;

// Every foreign key carries a name, and inverse sides own none.
#[ORM\Entity]
#[ORM\Table(name: 'orders')]
final class NamedForeignKeys
{
    public const string FK_CUSTOMER = 'fk_orders_customer';

    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\Column]
    public string $reference = '';

    #[ORM\ManyToOne(targetEntity: NamedForeignKeys::class)]
    #[ORM\JoinColumn(name: 'customer_id', foreignKeyName: NamedForeignKeys::FK_CUSTOMER)]
    public NamedForeignKeys|null $customer = null;

    // Composite foreign key: exactly one join column names it.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    #[orm\joincolumn(name: 'region_country', referencedColumnName: 'country', foreignKeyName: 'fk_orders_region')]
    public NamedForeignKeys|null $region = null;

    #[ORM\OneToOne(inversedBy: 'order')]
    #[JoinColumn(foreignKeyName: 'fk_orders_invoice')]
    public NamedForeignKeys|null $invoice = null;

    #[ORM\OneToOne(mappedBy: 'invoice')]
    public NamedForeignKeys|null $order = null;

    #[ORM\OneToOne(NamedForeignKeys::class, 'invoice')]
    public NamedForeignKeys|null $positionalInverse = null;

    /** @var list<NamedForeignKeys> */
    #[ORM\OneToMany(targetEntity: NamedForeignKeys::class, mappedBy: 'customer')]
    public array $orders = [];

    /** @var list<NamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: NamedForeignKeys::class, mappedBy: 'tags')]
    public array $taggedOrders = [];

    /** @var list<NamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: NamedForeignKeys::class, inversedBy: 'taggedOrders')]
    #[ORM\JoinTable(name: 'order_tag', foreignKeyName: 'fk_order_tag_order', inverseForeignKeyName: 'fk_order_tag_tag')]
    public array $tags = [];

    // The names sit on the nested join columns instead of the table, one of them named by position.
    /** @var list<NamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: NamedForeignKeys::class)]
    #[JoinTable(
        name: 'order_label',
        joinColumns: new JoinColumn(name: 'order_id', foreignKeyName: 'fk_order_label_order'),
        inverseJoinColumns: [new JoinColumn('label_id', foreignKeyName: 'fk_order_label_label')],
    )]
    public array $labels = [];

    // Unidirectional one-to-many goes through a join table too.
    /** @var list<NamedForeignKeys> */
    #[ORM\OneToMany(targetEntity: NamedForeignKeys::class)]
    #[ORM\JoinTable(name: 'order_note', foreignKeyName: 'fk_order_note_order', inverseForeignKeyName: 'fk_order_note_note')]
    public array $notes = [];

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(foreignKeyName: 'fk_orders_warehouse')]
        public NamedForeignKeys|null $warehouse = null,
    ) {
    }
}
