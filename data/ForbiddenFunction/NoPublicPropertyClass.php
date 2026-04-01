<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class NoPublicPropertyClass
{
    private string $name;
    protected string $value;
}
