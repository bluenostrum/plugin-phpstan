<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ClockClass
{
    public function seconds(): int
    {
        return time();
    }

    public function micro(): string
    {
        return microtime();
    }
}
