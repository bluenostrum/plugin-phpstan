<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Naming;

abstract class BaseProcessor
{
    abstract public function process(): void;
}
