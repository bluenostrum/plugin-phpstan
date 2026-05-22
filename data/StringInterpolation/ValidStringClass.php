<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\StringInterpolation;

use function sprintf;

final class ValidStringClass
{
    public function concatenation(string $name): string
    {
        return 'Hello ' . $name;
    }

    public function sprintf(string $name): string
    {
        return sprintf('Hello %s', $name);
    }

    public function plainDouble(): string
    {
        return "Hello world";
    }

    public function singleQuoted(): string
    {
        return 'Hello $name';
    }
}
