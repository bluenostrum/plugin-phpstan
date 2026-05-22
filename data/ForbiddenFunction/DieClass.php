<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class DieClass
{
    public function abort(): void
    {
        die('fatal');
    }

    public function quit(): void
    {
        exit(1);
    }
}
