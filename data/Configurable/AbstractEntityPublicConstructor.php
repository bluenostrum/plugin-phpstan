<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Configurable;

abstract class AbstractEntityPublicConstructor
{
    public function __construct(
        private string $name,
    ) {
    }
}
