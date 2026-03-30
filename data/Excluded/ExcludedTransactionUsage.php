<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

use Doctrine\ORM\EntityManagerInterface;

final class ExcludedTransactionUsage
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function execute(): void
    {
        $this->entityManager->flush();
    }
}
