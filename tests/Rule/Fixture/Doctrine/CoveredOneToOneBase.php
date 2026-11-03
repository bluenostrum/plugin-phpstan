<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// Doctrine copies a mapped superclass's unique constraints into each entity.
#[ORM\MappedSuperclass]
#[ORM\UniqueConstraint(name: 'uniq_identities_visa', columns: ['visa_id'])]
abstract class CoveredOneToOneBase
{
}
