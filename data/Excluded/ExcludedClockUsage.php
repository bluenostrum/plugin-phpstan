<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

use DateTimeImmutable;

final class ExcludedClockUsage
{
    public function create(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
