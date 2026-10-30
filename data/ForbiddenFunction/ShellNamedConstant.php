<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

const EXEC = 'exec';

final class ShellNamedConstant
{
    public function mode(): string
    {
        return EXEC;
    }
}
