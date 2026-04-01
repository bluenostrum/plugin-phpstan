<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

class ProtectedOnlyClass
{
    protected string $protectedProp;
    private string $privateProp;
}