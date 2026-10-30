<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;

// One-to-one mappings Doctrine does not back with a hashed unique index.
#[ORM\Entity]
#[ORM\Table(name: 'profiles')]
#[ORM\UniqueConstraint(name: 'uniq_profiles_owner', columns: ['owner_id'])]
final class OneToOneSides
{
    // Identifier: the primary key is the constraint.
    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'account_id', foreignKeyName: 'fk_profiles_account')]
    public OneToOneSides|null $account = null;

    #[ORM\OneToOne(mappedBy: 'profile')]
    public OneToOneSides|null $profile = null;

    #[ORM\OneToOne(OneToOneSides::class, 'profile')]
    public OneToOneSides|null $positionalInverse = null;

    // Composite join columns: Doctrine names the constraint after the field.
    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'region_code', referencedColumnName: 'code')]
    #[ORM\JoinColumn(name: 'region_country', referencedColumnName: 'country', foreignKeyName: 'fk_profiles_region')]
    public OneToOneSides|null $region = null;

    // The replacement shape: many-to-one under a named unique constraint.
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'owner_id', foreignKeyName: 'fk_profiles_owner')]
    public OneToOneSides|null $owner = null;
}
