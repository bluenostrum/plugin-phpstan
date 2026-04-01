<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

use bluenostrum\PhpStan\Tests\Rule\Data\TestInterface;

class ImplementsTestInterface implements TestInterface
{
    private string $property;
}