<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class EnvironmentClass
{
    public function read(): string|false
    {
        return getenv('APP_ENV');
    }

    public function configure(): void
    {
        ini_set('display_errors', '0');
    }

    public function log(): void
    {
        error_log('failed');
    }
}
