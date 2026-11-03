<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class MultiplePhpcsSuppressions
{
    /* An unrelated comment. */
    /** phpcs:ignore Generic.PHP.Syntax */
    public function first(): mixed
    {
        /* phpcs:ignore Generic.PHP.Syntax */ /** phpcs:ignore Generic.PHP.Syntax */
        $value = $this->second();

        return $value;
    }

    public function second(): mixed
    {
        return null;
    }
}
