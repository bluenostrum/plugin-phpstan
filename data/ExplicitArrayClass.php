<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data;

final class ExplicitArrayClass
{
    public function build(): array
    {
        $name = 'John';
        $age = 30;

        return ['name' => $name, 'age' => $age];
    }
}
