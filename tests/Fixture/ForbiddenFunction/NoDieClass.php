<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

use RuntimeException;

final class NoDieClass
{
    public function abort(): never
    {
        throw new RuntimeException('fatal');
    }
}
