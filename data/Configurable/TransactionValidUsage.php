<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Doctrine\ORM\EntityManagerInterface;

final class TransactionValidUsage
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function doWork(): void
    {
        $this->entityManager->persist(new \stdClass());
    }
}
