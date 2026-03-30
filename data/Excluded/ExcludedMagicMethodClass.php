<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedMagicMethodClass
{
    public function __get(string $name): mixed
    {
        return null;
    }
}
