<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

use Bluenostrum\PhpStan\Tests\Rule\Data\TestInterface;

class NonFinalTestInterfaceImpl implements TestInterface
{
    private string $content;
}
