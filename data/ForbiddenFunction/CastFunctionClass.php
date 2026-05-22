<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class CastFunctionClass
{
    public function usingIntval(string $value): int
    {
        return intval($value);
    }

    public function usingStrval(int $value): string
    {
        return strval($value);
    }
}
