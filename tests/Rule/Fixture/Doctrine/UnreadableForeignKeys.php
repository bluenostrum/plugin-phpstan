<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// No identifier leads the primary key, and the mapping the rule cannot read is
// left alone: an index that does not evaluate or lists anything but column names
// covers nothing, and a join column that does not evaluate to a name is not checked.
#[ORM\Entity]
#[ORM\Table(name: 'drafts')]
#[ORM\Index(name: 'idx_drafts_unknown', columns: [UnreadableForeignKeys::UNKNOWN_COLUMN])]
#[ORM\Index(name: 'idx_drafts_reviewer', columns: ['reviewer_id'])]
#[ORM\Index(name: 'idx_drafts_owner', columns: ['owner_id', 42])]
final class UnreadableForeignKeys
{
    #[ORM\ManyToOne]
    public UnreadableForeignKeys|null $reviewer = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: UnreadableForeignKeys::UNKNOWN_COLUMN, foreignKeyName: 'fk_drafts_author')]
    public UnreadableForeignKeys|null $author = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 42, foreignKeyName: 'fk_drafts_editor')]
    public UnreadableForeignKeys|null $editor = null;

    #[ORM\ManyToOne]
    public UnreadableForeignKeys|null $owner = null;
}
