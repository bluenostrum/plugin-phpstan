<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Clock;

final class ClockDirectInstantiation
{
    public function createDate(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
