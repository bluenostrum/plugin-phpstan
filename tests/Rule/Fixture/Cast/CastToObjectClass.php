<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Cast;

final class CastToObjectClass
{
    public function run(array $value): object
    {
        return (object) $value;
    }
}
