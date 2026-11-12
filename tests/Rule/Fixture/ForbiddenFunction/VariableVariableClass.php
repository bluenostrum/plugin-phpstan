<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class VariableVariableClass
{
    public function read(string $name): mixed
    {
        return $$name;
    }
}
