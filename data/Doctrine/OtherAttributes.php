<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use PHPUnit\Framework\Attributes\Test;

// Unrelated attributes, and a same-named class from another namespace.
#[ORM\Entity]
#[ORM\Table(name: 'products')]
#[Index]
final class OtherAttributes
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[Test]
    public function looksLikeATest(): void
    {
    }
}
