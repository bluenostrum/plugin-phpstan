<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class SuppressedErrorClass
{
    /** @phpstan-ignore-next-line */
    private mixed $value;

    /** @psalm-suppress MixedAssignment */
    public function doSomething(): void
    {
    }
}
