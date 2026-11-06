<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinTable;
use Doctrine\ORM\Mapping\ManyToMany;

final class UnnamedJoinTables
{
    /** @var list<UnnamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: UnnamedJoinTables::class)]
    public array $tags = [];

    /** @var list<UnnamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: UnnamedJoinTables::class)]
    #[ORM\JoinTable]
    public array $bare = [];

    /** @var list<UnnamedJoinTables> */
    #[ManyToMany(targetEntity: UnnamedJoinTables::class)]
    #[JoinTable(name: '')]
    public array $blank = [];

    /** @var list<UnnamedJoinTables> */
    #[ManyToMany(UnnamedJoinTables::class, null, 'boxes')]
    public array $nullMappedBy = [];

    /** @var list<UnnamedJoinTables> */
    #[ORM\ManyToMany(targetEntity: UnnamedJoinTables::class)]
    #[ORM\JoinTable(schema: 'sales')]
    public array $schemaOnly = [];

    public function __construct(
        /** @var list<UnnamedJoinTables> */
        #[ORM\ManyToMany(targetEntity: UnnamedJoinTables::class)]
        public array $promoted = [],
    ) {
    }
}
