<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class CompactClass
{
    public function build(): array
    {
        $name = 'John';
        $age = 30;

        return compact('name', 'age');
    }
}
