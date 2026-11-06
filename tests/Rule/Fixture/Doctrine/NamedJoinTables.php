<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinTable;

final class NamedJoinTables
{
    /** @var list<NamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: NamedJoinTables::class, inversedBy: 'taggedOrders')]
    #[ORM\JoinTable(name: 'order_tag')]
    public array $tags = [];

    /** @var list<NamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: NamedJoinTables::class)]
    #[JoinTable('order_label')]
    public array $labels = [];

    // Inverse sides own no table.
    /** @var list<NamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: NamedJoinTables::class, mappedBy: 'tags')]
    public array $taggedOrders = [];

    /** @var list<NamedJoinTables> */
    #[ORM\ManyToMany(NamedJoinTables::class, 'labels')]
    public array $labelledOrders = [];

    // Not a many-to-many.
    #[ORM\ManyToOne]
    public NamedJoinTables|null $parent = null;

    public string $name = '';
}
