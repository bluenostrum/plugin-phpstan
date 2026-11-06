<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\ManyToOne;

final class EagerFetches
{
    #[ORM\ManyToOne(fetch: 'EAGER')]
    public EagerFetches|null $owner = null;

    #[ManyToOne(null, null, 'eager')]
    public EagerFetches|null $positional = null;

    #[ORM\OneToOne(fetch: 'EAGER')]
    public EagerFetches|null $twin = null;

    /** @var list<EagerFetches> */
    #[ORM\OneToMany(mappedBy: 'owner', fetch: 'EAGER')]
    public array $owned = [];

    /** @var list<EagerFetches> */
    #[ORM\ManyToMany(targetEntity: EagerFetches::class, fetch: 'EAGER')]
    public array $related = [];

    /** @var list<EagerFetches> */
    #[ORM\ManyToMany(EagerFetches::class, null, null, null, 'EAGER')]
    public array $positionalRelated = [];
}
