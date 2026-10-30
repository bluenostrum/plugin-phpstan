<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

interface MagicMethodInterface
{
    public function __get(string $name): mixed;
}
