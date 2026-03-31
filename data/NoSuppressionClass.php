<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class NoSuppressionClass
{
    /** A normal docblock without suppression. */
    private string $value;

    public function doSomething(): void
    {
    }
}
