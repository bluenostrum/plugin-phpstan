<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock;

class MixedVisibilityClass
{
    private string $privateProp;
    public string $publicProp;
    private string $anotherPrivateProp;
    protected string $protectedProp;
}
