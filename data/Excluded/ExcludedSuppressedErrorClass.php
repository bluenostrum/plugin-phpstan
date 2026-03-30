<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\Excluded;

final class ExcludedSuppressedErrorClass
{
    /** @phpstan-ignore-next-line */
    private mixed $value;
}
