<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Cast;

final class NonCanonicalCastClass
{
    public function integerCast(string $value): int
    {
        return (integer) $value;
    }

    public function booleanCast(string $value): bool
    {
        return (boolean) $value;
    }

    public function doubleCast(string $value): float
    {
        return (double) $value;
    }

    public function binaryCast(int $value): string
    {
        return (binary) $value;
    }
}
