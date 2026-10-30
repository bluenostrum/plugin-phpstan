<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class PsalmSuppressionClass
{
    private string $value;

    /** @psalm-suppress MixedAssignment */
    public function doSomething(): void
    {
    }
}
