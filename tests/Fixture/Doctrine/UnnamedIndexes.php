<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\UniqueConstraint;

#[ORM\Entity]
#[ORM\Table(name: 'orders')]
#[ORM\UniqueConstraint(columns: ['reference'])]
#[ORM\Index(columns: ['customer_id'])]
#[UniqueConstraint(fields: ['number'])]
#[ORM\Index(name: '', columns: ['placed_at'])]
#[ORM\UniqueConstraint(name: '   ', columns: ['token'])]
#[ORM\Index(name: null, columns: ['status'])]
#[ORM\Index(columns: ['shipped_at'], name: UnnamedIndexes::BLANK)]
#[ORM\Index(['archived_at'])]
final class UnnamedIndexes
{
    public const string BLANK = '';
}
