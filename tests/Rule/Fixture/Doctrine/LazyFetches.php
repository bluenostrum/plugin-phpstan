<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

final class LazyFetches
{
    #[ORM\ManyToOne]
    public LazyFetches|null $default = null;

    #[ORM\ManyToOne(fetch: 'LAZY')]
    public LazyFetches|null $lazy = null;

    // The second positional parameter of ManyToOne is cascade, not fetch.
    #[ORM\ManyToOne(null, ['persist'])]
    public LazyFetches|null $cascading = null;

    #[ORM\OneToOne(fetch: 'LAZY')]
    public LazyFetches|null $twin = null;

    /** @var list<LazyFetches> */
    #[ORM\OneToMany(mappedBy: 'default', fetch: 'EXTRA_LAZY')]
    public array $owned = [];

    /** @var list<LazyFetches> */
    #[ORM\ManyToMany(targetEntity: LazyFetches::class, fetch: 'LAZY')]
    public array $related = [];

    // Same name as Doctrine's attribute, other namespace: not matched.
    #[ManyToOne(fetch: 'EAGER')]
    public LazyFetches|null $homonym = null;
}
