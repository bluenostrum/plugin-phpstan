<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

abstract class AbstractEntityValidConstructor
{
    protected function __construct(
        private string $name,
    ) {
    }
}
