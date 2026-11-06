<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// Single-table inheritance: the child shares its parent's table and declares none.
#[ORM\Entity]
final class TablePerson extends TableParty
{
}

#[ORM\Entity]
#[ORM\Table('invoices')]
final class TablePositional
{
}

#[ORM\Entity]
#[ORM\Table(name: TableParty::NAME, schema: 'sales')]
final class TableConstant
{
}

// A mapped superclass maps no table.
#[ORM\MappedSuperclass]
abstract class TableAudited
{
}

// Not an entity.
final class TablePlain
{
}
