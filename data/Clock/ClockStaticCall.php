<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Clock;

final class ClockStaticCall
{
    public function createDate(): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('Y-m-d', '2025-01-01');
    }
}
