<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Doctrine\DBAL\Connection;

final class TransactionManualBegin
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function doWork(): void
    {
        $this->connection->beginTransaction();
        $this->connection->commit();
    }
}
