<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Reflection;

use ReflectionMethod;
use ReflectionProperty;

final class SetAccessibleClass
{
    public function run(): void
    {
        $method = new ReflectionMethod(self::class, 'run');
        $method->setAccessible(true);
    }

    public function open(Door|ReflectionProperty $target): void
    {
        $target->setAccessible(true);
    }
}
