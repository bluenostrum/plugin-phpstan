<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Reflection;

use ReflectionMethod;

final class SetAccessibleClass
{
    public function run(): void
    {
        $method = new ReflectionMethod(self::class, 'run');
        $method->setAccessible(true);
    }
}
