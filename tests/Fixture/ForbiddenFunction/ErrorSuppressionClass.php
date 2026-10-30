<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ErrorSuppressionClass
{
    public function read(string $path): string|false
    {
        return @file_get_contents($path);
    }
}
