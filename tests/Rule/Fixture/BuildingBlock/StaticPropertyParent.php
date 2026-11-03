<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock;

class StaticPropertyParent
{
    private static int $counter = 0;

    public function increment(): void
    {
        self::$counter++;
    }
}
