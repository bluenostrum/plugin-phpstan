<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Enum;

enum BackedEnum: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
