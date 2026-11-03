<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(
    name: 'legacy',
    indexes: [new ORM\Index(name: 'idx_legacy_code', columns: ['code'])],
    uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_legacy_token', columns: ['token'])],
)]
final class ImplicitIndexes
{
    public const bool UNIQUE = true;

    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\Column(unique: true)]
    public string $code = '';

    #[ORM\Column('token', 'string', null, null, null, true)]
    public string $token = '';

    #[orm\column(unique: ImplicitIndexes::UNIQUE)]
    public string $slug = '';
}

#[ORM\Entity]
#[ORM\Table('legacy_positional', null, [new ORM\Index(name: 'idx_legacy_positional_code', columns: ['code'])])]
final class ImplicitIndexesPositional
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;
}

#[ORM\Entity]
#[ORM\Table(name: 'legacy_constraints', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_legacy_constraints_code', columns: ['code'])])]
final class ImplicitConstraints
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;
}
