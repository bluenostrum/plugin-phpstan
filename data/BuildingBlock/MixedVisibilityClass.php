<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

class MixedVisibilityClass
{
    private string $privateProp;
    public string $publicProp;
    private string $anotherPrivateProp;
    protected string $protectedProp;
}
