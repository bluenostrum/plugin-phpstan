<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\Index;
use Doctrine\ORM\Mapping\UniqueConstraint;

// Every index and constraint carries a name: as a named argument, as the
// positional first argument (ORM 3), as the positional third argument of
// #[Index] (ORM 2), or as a class constant; a name PHPStan cannot resolve to
// constant strings is given the benefit of the doubt.
#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\Index(name: 'idx_users_created_at', columns: ['created_at'])]
#[UniqueConstraint('uniq_users_username', ['username'])]
#[Index(['tenant_id'], null, 'idx_users_tenant_id')]
#[orm\index(name: NamedIndexes::IDX_STATUS, columns: ['status'])]
#[ORM\Index(columns: ['country'], name: 'idx_users_country')]
#[ORM\Index(name: PHP_OS, columns: ['platform'])]
final class NamedIndexes
{
    public const string IDX_STATUS = 'idx_users_status';
}
