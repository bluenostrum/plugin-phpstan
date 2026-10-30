<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class ReviewedBase
{
    #[ORM\ManyToOne]
    public ReviewedBase|null $editor = null;
}
