<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class ErrorSuppressionClass
{
    public function read(string $path): string|false
    {
        return @file_get_contents($path);
    }
}
