<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Suppression;

final class PsalmSuppressionClass
{
    private string $value;

    /** @psalm-suppress MixedAssignment */
    public function doSomething(): void
    {
    }
}
