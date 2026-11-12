<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// The declared constraints below span none of the join columns exactly, so the
// schema tool keeps the implicit UNIQ_<hash> index next to them; one that does
// not evaluate, or names no column, spans nothing.
#[ORM\Entity]
#[ORM\Table(name: 'accounts')]
#[ORM\UniqueConstraint(name: 'uniq_accounts_unknown', columns: [OwningOneToOne::UNKNOWN_COLUMN])]
#[ORM\UniqueConstraint(name: 'uniq_accounts_numbered', columns: [42])]
#[ORM\UniqueConstraint(name: 'uniq_accounts_settings_region', columns: ['settings_id', 'region'])]
#[ORM\Index(name: 'idx_accounts_avatar', columns: ['avatar_id'])]
#[ORM\UniqueConstraint(name: 'uniq_accounts_cover', columns: ['cover_image_id'])]
#[ORM\UniqueConstraint(name: 'uniq_accounts_banner_id', fields: ['banner', 'id'])]
final class OwningOneToOne
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    // Spanned by a wider unique constraint only.
    #[ORM\OneToOne]
    public OwningOneToOne|null $settings = null;

    // Spanned by a plain index only.
    #[orm\onetoone(inversedBy: 'account')]
    #[ORM\JoinColumn(name: 'avatar_id', foreignKeyName: 'fk_accounts_avatar')]
    public OwningOneToOne|null $avatar = null;

    // Unique constraint on another column.
    #[ORM\OneToOne(OwningOneToOne::class, null)]
    public OwningOneToOne|null $cover = null;

    #[ORM\OneToOne]
    #[ORM\OneToOne(inversedBy: 'twin')]
    public OwningOneToOne|null $twin = null;

    public function __construct(
        // Named among other fields only.
        #[ORM\OneToOne]
        public OwningOneToOne|null $banner = null,
    ) {
    }
}
