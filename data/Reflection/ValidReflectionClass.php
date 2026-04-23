<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Reflection;

use ReflectionMethod;

final class ValidReflectionClass
{
    public function run(): string
    {
        $method = new ReflectionMethod(self::class, 'run');

        return $method->getName();
    }
}
