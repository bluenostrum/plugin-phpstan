<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\StringInterpolation;

final class InterpolatedStringClass
{
    public function simple(string $name): string
    {
        return "Hello $name";
    }

    public function braced(string $name): string
    {
        return "Hello {$name}!";
    }

    public function multiple(string $first, string $last): string
    {
        return "$first $last";
    }
}
