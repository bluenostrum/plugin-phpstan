<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// Owning one-to-ones whose join column a declared unique constraint spans:
// the schema tool drops the UNIQ_<hash> index in favour of the declared one.
#[ORM\Entity]
#[ORM\Table(name: 'identities')]
#[ORM\UniqueConstraint(name: 'uniq_identities_passport', columns: ['PASSPORT_ID'])]
#[ORM\UniqueConstraint(name: 'uniq_identities_card', fields: ['card'])]
#[ORM\UniqueConstraint('uniq_identities_licence', [self::LICENCE_COLUMN])]
#[ORM\UniqueConstraint(name: 'uniq_identities_residence', columns: ['`residence_id`'])]
#[ORM\UniqueConstraint(name: 'uniq_identities_permit', columns: ['"permit_ref"'])]
#[ORM\UniqueConstraint(name: 'uniq_identities_badge', columns: ['badgeId'])]
final class CoveredOneToOne extends CoveredOneToOneBase
{
    private const string LICENCE_COLUMN = 'licence_id';

    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;

    // By columns, compared ignoring case.
    #[ORM\OneToOne(inversedBy: 'holder')]
    #[ORM\JoinColumn(name: 'passport_id', foreignKeyName: 'fk_identities_passport')]
    public CoveredOneToOne|null $passport = null;

    // By fields naming the property; the join column defaults to card_id.
    #[ORM\OneToOne]
    public CoveredOneToOne|null $card = null;

    // Positional arguments on both sides, through a class constant.
    #[ORM\OneToOne]
    #[ORM\JoinColumn(self::LICENCE_COLUMN)]
    public CoveredOneToOne|null $licence = null;

    // Inherited from the mapped superclass; the join column defaults to visa_id.
    #[ORM\OneToOne]
    public CoveredOneToOne|null $visa = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'permit_ref')]
    public CoveredOneToOne|null $permit = null;

    #[ORM\OneToOne]
    public CoveredOneToOne|null $badge = null;

    public function __construct(
        // Quoted column name on the constraint, promoted property.
        #[ORM\OneToOne]
        #[ORM\JoinColumn(name: 'residence_id')]
        public CoveredOneToOne|null $residence = null,
    ) {
    }
}
