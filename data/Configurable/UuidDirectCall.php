<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

use Ramsey\Uuid\Uuid;

final class UuidDirectCall
{
    public function generate(): string
    {
        return Uuid::uuid7()->toString();
    }
}
