<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class BacktickClass
{
    public function run(): string|false
    {
        return `ls -la`;
    }
}
