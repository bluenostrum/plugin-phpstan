<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Doctrine\ORM\EntityManagerInterface;

final class RepositoryPersistCall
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
