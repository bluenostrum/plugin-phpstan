<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\BuildingBlock;

class PublicPropertyClass
{
    public string $publicProp;
    protected string $protectedProp;
    private string $privateProp;
}