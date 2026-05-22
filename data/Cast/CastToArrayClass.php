<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Cast;

final class CastToArrayClass
{
    public function run(object $value): array
    {
        return (array) $value;
    }
}
