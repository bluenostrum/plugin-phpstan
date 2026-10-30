<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'audited_unindexed')]
final class UnindexedAudited extends AuditedBase
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;
}
