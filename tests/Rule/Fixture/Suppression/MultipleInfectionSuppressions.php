<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Suppression;

final class MultipleInfectionSuppressions
{
    /* An unrelated comment. */
    /** @infection-ignore-all */
    public function first(): mixed
    {
        /* @infection-ignore-all */ /** @infection-ignore-all */
        $value = $this->second();

        return $value;
    }

    public function second(): mixed
    {
        return null;
    }
}
