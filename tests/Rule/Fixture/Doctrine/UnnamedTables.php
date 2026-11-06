<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Table;

#[Entity]
final class TableMissing
{
}

#[Entity]
#[Table(name: '')]
final class TableBlank
{
}

#[ORM\Entity]
#[ORM\Table]
final class TableBare
{
}

#[ORM\Entity]
#[ORM\Table(schema: 'sales')]
final class TableSchemaOnly
{
}

#[ORM\Entity]
#[ORM\Table(null)]
final class TableNull
{
}

#[ORM\Entity]
final class TableAliasedMissing
{
}

#[Entity]
#[Table(name: '  ')]
final class TableWhitespace
{
}

// A mapped superclass maps no table, so its entity child needs its own.
#[Entity]
final class TableMappedChild extends TableMappedBase
{
}
