<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedPsalmSuppressionClass
{
    /** @psalm-suppress MixedAssignment */
    private string $value;
}
