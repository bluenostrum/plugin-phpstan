<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class GlobalKeywordClass
{
    public function run(): mixed
    {
        global $config;

        return $config;
    }
}
