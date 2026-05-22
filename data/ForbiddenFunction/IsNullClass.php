<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class IsNullClass
{
    public function run(mixed $value): bool
    {
        return is_null($value);
    }
}
