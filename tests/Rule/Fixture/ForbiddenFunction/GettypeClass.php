<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class GettypeClass
{
    public function run(mixed $value): string
    {
        return gettype($value);
    }
}
