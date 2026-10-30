<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class FuncGetArgsClass
{
    public function run(): array
    {
        return func_get_args();
    }
}
