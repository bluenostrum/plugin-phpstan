<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'deliveries')]
#[ORM\Index(name: 'idx_deliveries_customer', columns: ['customer_ref'])]
#[ORM\Index('idx_deliveries_depot', null, ['depot'])]
#[ORM\Index(name: 'idx_deliveries_vehicle', columns: ['"vehicle_id"'])]
final class PartlyIndexedForeignKeys
{
    #[ORM\Id]
    #[ORM\ManyToOne]
    public PartlyIndexedForeignKeys|null $account = null;

    #[ORM\ManyToOne]
    public PartlyIndexedForeignKeys|null $courier = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn('customer_ref')]
    public PartlyIndexedForeignKeys|null $customer = null;

    #[ORM\ManyToOne]
    public PartlyIndexedForeignKeys|null $depot = null;

    #[ORM\ManyToOne]
    public PartlyIndexedForeignKeys|null $vehicle = null;

    #[ORM\OneToOne(PartlyIndexedForeignKeys::class)]
    public PartlyIndexedForeignKeys|null $driver = null;
}
