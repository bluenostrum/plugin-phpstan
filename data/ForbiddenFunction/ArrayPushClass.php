<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class ArrayPushClass
{
    public function run(): array
    {
        $items = [];
        array_push($items, 'value');

        return $items;
    }
}
