<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Cast;

final class CanonicalCastClass
{
    public function intCast(string $value): int
    {
        return (int) $value;
    }

    public function boolCast(string $value): bool
    {
        return (bool) $value;
    }

    public function floatCast(string $value): float
    {
        return (float) $value;
    }

    public function stringCast(int $value): string
    {
        return (string) $value;
    }
}
