<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Reflection;

final class Door
{
    public bool $accessible = false;

    public function setAccessible(bool $accessible): void
    {
        $this->accessible = $accessible;
    }
}
