<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ShellExecutionClass
{
    public function backtick(): string|false
    {
        return `ls -la`;
    }

    public function exec(): void
    {
        exec('ls -la');
    }

    public function shellExec(): string|false|null
    {
        return shell_exec('ls -la');
    }
}
