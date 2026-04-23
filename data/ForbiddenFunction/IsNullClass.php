<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class IsNullClass
{
    public function run(mixed $value): bool
    {
        return is_null($value);
    }
}
