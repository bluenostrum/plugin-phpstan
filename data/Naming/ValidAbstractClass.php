<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Naming;

abstract class BaseProcessor
{
    abstract public function process(): void;
}
