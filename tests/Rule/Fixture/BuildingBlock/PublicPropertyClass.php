<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\BuildingBlock;

class PublicPropertyClass
{
    public string $publicProp;
    protected string $protectedProp;
    private string $privateProp;
}