<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class PhpstanSuppressions
{
    /* An unrelated comment. */
    /** @phpstan-ignore missingType.return */
    public function first(): mixed
    {
        $value = $this->second(); // @phpstan-ignore-line
        $other = $this->second(); // @phpstan-ignore bluenostrum.suppression.phpstan

        // @phpstan-ignore-next-line
        return [$value, $other];
    }

    public function second(): mixed
    {
        /* @phpstan-ignore-line */ /** @phpstan-ignore-next-line */
        return null;
    }
}
