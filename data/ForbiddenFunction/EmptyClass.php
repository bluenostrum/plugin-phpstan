<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class EmptyClass
{
    public function run(mixed $value): bool
    {
        return empty($value);
    }
}
