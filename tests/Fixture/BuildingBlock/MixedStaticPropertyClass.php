<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock;

final class MixedStaticPropertyClass
{
    private int $instance = 0;
    private static int $first = 0;
    private static int $second = 0;
}
