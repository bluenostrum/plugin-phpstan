<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class MagicMethodAfterRegularMethodClass
{
    public function name(): string
    {
        return 'name';
    }

    public function __get(string $name): mixed
    {
        return null;
    }
}
