<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Reflection;

use ReflectionMethod;

final class ValidReflectionClass
{
    public function run(): string
    {
        $method = new ReflectionMethod(self::class, 'run');

        return $method->getName();
    }

    public function open(Door $door, string $name): void
    {
        $door->setAccessible(true);
        $door->{$name}(true);
    }
}
