<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

use Ramsey\Uuid\Uuid;

final class ExcludedUuidUsage
{
    public function generate(): string
    {
        return Uuid::uuid7()->toString();
    }
}
