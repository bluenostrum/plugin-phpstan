<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Clock;

use Psr\Clock\ClockInterface;

final class ClockValidUsage
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now();
    }
}
