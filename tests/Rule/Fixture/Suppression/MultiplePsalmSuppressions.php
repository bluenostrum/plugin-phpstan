<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class MultiplePsalmSuppressions
{
    /* An unrelated comment. */
    /** @psalm-suppress MixedAssignment */
    public function first(): mixed
    {
        /* @psalm-suppress MixedAssignment */ /** @psalm-suppress MixedAssignment */
        $value = $this->second();

        return $value;
    }

    public function second(): mixed
    {
        return null;
    }
}
