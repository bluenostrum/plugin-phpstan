<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class EnvironmentClass
{
    public function locale(): string|false
    {
        return setlocale(LC_ALL, 'C');
    }

    public function log(): void
    {
        error_log('failed');
    }
}
