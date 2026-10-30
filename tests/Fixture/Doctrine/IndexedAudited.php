<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'audited_indexed')]
#[ORM\Index(name: 'idx_audited_indexed_created_by', columns: ['created_by_id'])]
final class IndexedAudited extends AuditedBase
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;
}
