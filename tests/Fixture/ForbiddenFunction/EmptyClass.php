<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class EmptyClass
{
    public function run(mixed $value): bool
    {
        return empty($value);
    }
}
