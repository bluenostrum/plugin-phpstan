<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class NoPublicPropertyClass
{
    private string $name;
    protected string $value;
}
