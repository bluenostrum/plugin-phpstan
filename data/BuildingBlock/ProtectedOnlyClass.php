<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

class ProtectedOnlyClass
{
    protected string $protectedProp;
    private string $privateProp;
}