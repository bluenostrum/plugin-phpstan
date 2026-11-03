<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'approved')]
final class ApprovedEntity extends ApprovedBase
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\ManyToOne]
    public ApprovedEntity|null $approvedBy = null;
}
