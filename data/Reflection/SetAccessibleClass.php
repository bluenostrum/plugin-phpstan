<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Reflection;

use ReflectionMethod;

final class SetAccessibleClass
{
    public function run(): void
    {
        $method = new ReflectionMethod(self::class, 'run');
        $method->setAccessible(true);
    }
}
