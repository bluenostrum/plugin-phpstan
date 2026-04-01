<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Doctrine\ORM\EntityManagerInterface;

final class RepositoryValidUsage
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function findById(int $id): ?object
    {
        return $this->entityManager->find(\stdClass::class, $id);
    }
}
