<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class StrictComparisonClass
{
    public function check(mixed $a, mixed $b): bool
    {
        return $a === $b;
    }

    public function checkNot(mixed $a, mixed $b): bool
    {
        return $a !== $b;
    }
}
