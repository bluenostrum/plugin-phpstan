<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class EvalClass
{
    public function run(string $code): mixed
    {
        return eval($code);
    }
}
