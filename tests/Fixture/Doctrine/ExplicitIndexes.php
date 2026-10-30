<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// Uniqueness and indexes declared only through the class-level attributes.
#[ORM\Entity]
#[ORM\Table(name: 'modern', schema: 'app', indexes: null, uniqueConstraints: null, options: ['charset' => 'utf8mb4'])]
#[ORM\UniqueConstraint(name: 'uniq_modern_code', columns: ['code'])]
final class ExplicitIndexes
{
    public const bool FLAG = false;

    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\Column]
    public string $code = '';

    #[ORM\Column(unique: false)]
    public string $token = '';

    #[ORM\Column(unique: ExplicitIndexes::FLAG)]
    public string $slug = '';

    #[ORM\Column('legacy_name', 'string', 32, null, null, false)]
    public string $legacy = '';
}
