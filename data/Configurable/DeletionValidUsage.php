<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Doctrine\ORM\EntityManagerInterface;

final class DeletionValidUsage
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function delete(object $entity): void
    {
        $this->entityManager->remove($entity);
    }
}
