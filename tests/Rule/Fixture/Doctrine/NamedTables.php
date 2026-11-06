<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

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

#[ORM\MappedSuperclass]
abstract class TableAudited
{
}

final class TablePlain
{
}
