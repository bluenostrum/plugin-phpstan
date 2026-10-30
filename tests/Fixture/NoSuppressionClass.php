<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class NoSuppressionClass
{
    /** A normal docblock without suppression. */
    private string $value;

    public function doSomething(): void
    {
    }
}
