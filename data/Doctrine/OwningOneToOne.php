<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Doctrine;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'accounts')]
final class OwningOneToOne
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    #[ORM\OneToOne]
    public OwningOneToOne|null $settings = null;

    #[orm\onetoone(inversedBy: 'account')]
    #[ORM\JoinColumn(name: 'avatar_id', foreignKeyName: 'fk_accounts_avatar')]
    public OwningOneToOne|null $avatar = null;

    #[ORM\OneToOne(OwningOneToOne::class, null)]
    public OwningOneToOne|null $cover = null;

    public function __construct(
        #[ORM\OneToOne]
        public OwningOneToOne|null $banner = null,
    ) {
    }
}
