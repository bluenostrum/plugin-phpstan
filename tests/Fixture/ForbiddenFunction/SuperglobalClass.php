<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class SuperglobalClass
{
    public function getParam(): string
    {
        return $_GET['param'] ?? '';
    }

    public function getEnv(): string
    {
        return $_ENV['APP_ENV'] ?? 'prod';
    }
}
