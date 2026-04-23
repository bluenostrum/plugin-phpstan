<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

final class StaticPropertyClass
{
    private static int $counter = 0;

    public function increment(): void
    {
        self::$counter++;
    }
}
