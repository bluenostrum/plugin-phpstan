<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinColumn;

#[ORM\Entity]
#[ORM\Table(name: 'shipments')]
final class UnnamedForeignKeys
{
    public const string BLANK = '';

    #[ORM\ManyToOne]
    public UnnamedForeignKeys|null $order = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'carrier_id')]
    public UnnamedForeignKeys|null $carrier = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(foreignKeyName: '')]
    public UnnamedForeignKeys|null $origin = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(foreignKeyName: null)]
    public UnnamedForeignKeys|null $destination = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code', foreignKeyName: '   ')]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country', foreignKeyName: UnnamedForeignKeys::BLANK)]
    public UnnamedForeignKeys|null $region = null;

    #[ORM\OneToOne(inversedBy: 'shipment')]
    public UnnamedForeignKeys|null $invoice = null;

    #[ORM\OneToOne]
    public UnnamedForeignKeys|null $label = null;

    /** @var list<UnnamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: UnnamedForeignKeys::class)]
    public array $tags = [];

    /** @var list<UnnamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: UnnamedForeignKeys::class)]
    #[ORM\JoinTable(name: 'shipment_label')]
    public array $labels = [];

    /** @var list<UnnamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: UnnamedForeignKeys::class)]
    #[ORM\JoinTable(name: 'shipment_box', foreignKeyName: 'fk_shipment_box_shipment')]
    public array $boxes = [];

    /** @var list<UnnamedForeignKeys> */
    #[ORM\ManyToMany(targetEntity: UnnamedForeignKeys::class)]
    #[ORM\JoinTable(
        name: 'shipment_pallet',
        joinColumns: [new JoinColumn(name: 'shipment_id')],
        inverseJoinColumns: new JoinColumn(name: 'pallet_id', foreignKeyName: 'fk_shipment_pallet_pallet'),
    )]
    public array $pallets = [];

    #[ORM\ManyToOne(UnnamedForeignKeys::class, ['persist'])]
    public UnnamedForeignKeys|null $parcel = null;

    public function __construct(
        #[ORM\ManyToOne]
        public UnnamedForeignKeys|null $warehouse = null,
    ) {
    }
}
