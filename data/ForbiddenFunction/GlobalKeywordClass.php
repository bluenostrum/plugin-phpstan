<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class GlobalKeywordClass
{
    public function run(): mixed
    {
        global $config;

        return $config;
    }
}
