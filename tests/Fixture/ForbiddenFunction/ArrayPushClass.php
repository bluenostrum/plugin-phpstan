<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ArrayPushClass
{
    public function run(): array
    {
        $items = [];
        array_push($items, 'value');

        return $items;
    }
}
