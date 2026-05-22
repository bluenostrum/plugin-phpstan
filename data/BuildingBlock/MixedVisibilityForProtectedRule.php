<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

class MixedVisibilityForProtectedRule
{
    private string $privateProp;
    public string $publicPropOne;
    protected string $protectedProp;
    public string $publicPropTwo;
}
