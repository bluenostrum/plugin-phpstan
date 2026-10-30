<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// A mapped superclass owns no table: its association is checked on each entity.
#[ORM\MappedSuperclass]
abstract class AuditedBase
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'created_by_id', foreignKeyName: 'fk_created_by')]
    public AuditedBase|null $createdBy = null;
}
