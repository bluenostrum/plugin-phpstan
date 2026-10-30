<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class MagicMethodClass
{
    public function __get(string $name): mixed
    {
        return null;
    }

    public function __set(string $name, mixed $value): void
    {
    }

    public function __call(string $name, array $arguments): mixed
    {
        return null;
    }

    public function __sleep(): array
    {
        return [];
    }

    public function __wakeup(): void
    {
    }
}
