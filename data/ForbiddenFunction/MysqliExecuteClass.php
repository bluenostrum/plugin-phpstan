<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

use mysqli;

final class MysqliExecuteClass
{
    public function run(mysqli $connection): void
    {
        $stmt = $connection->prepare('SELECT 1');
        mysqli_execute($stmt);
    }
}
