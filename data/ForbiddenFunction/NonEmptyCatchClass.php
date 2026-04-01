<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

use RuntimeException;

final class NonEmptyCatchClass
{
    public function run(): void
    {
        try {
            $this->doSomething();
        } catch (RuntimeException $e) {
            throw new RuntimeException('Wrapped', 0, $e);
        }
    }

    private function doSomething(): void
    {
    }
}
