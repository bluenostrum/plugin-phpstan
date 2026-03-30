<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedLooseComparisonClass
{
    public function check(mixed $a, mixed $b): bool
    {
        return $a == $b;
    }
}
