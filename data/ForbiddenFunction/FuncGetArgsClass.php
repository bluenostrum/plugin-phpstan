<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class FuncGetArgsClass
{
    public function run(): array
    {
        return func_get_args();
    }
}
