<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

use Doctrine\ORM\EntityManagerInterface;

final class ExcludedRepositoryUsage
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function save(): void
    {
        $this->entityManager->persist(new \stdClass());
    }
}
