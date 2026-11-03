<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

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
