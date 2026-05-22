<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

final class NoStaticPropertyClass
{
    private int $counter = 0;

    public function increment(): void
    {
        $this->counter++;
    }
}
