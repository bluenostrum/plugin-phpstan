<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

use RuntimeException;

final class EmptyCatchClass
{
    public function run(): void
    {
        try {
            $this->doSomething();
        } catch (RuntimeException) {
        }
    }

    private function doSomething(): void
    {
    }
}
