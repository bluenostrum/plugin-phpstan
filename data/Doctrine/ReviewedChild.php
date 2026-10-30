<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reviewed_child')]
final class ReviewedChild extends ReviewedEntity
{
    #[ORM\ManyToOne]
    public ReviewedChild|null $approver = null;
}
