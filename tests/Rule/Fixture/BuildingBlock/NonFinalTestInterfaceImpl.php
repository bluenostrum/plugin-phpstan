<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock;

use Bluenostrum\PhpStan\Tests\Rule\Fixture\TestInterface;

class NonFinalTestInterfaceImpl implements TestInterface
{
    private string $content;
}
