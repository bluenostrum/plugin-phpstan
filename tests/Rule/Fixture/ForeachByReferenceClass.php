<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ForeachByReferenceClass
{
    /** @param list<int> $values */
    public function run(array $values): void
    {
        foreach ($values as &$value) {
            ++$value;
        }

        unset($value);

        foreach ($values as $copy) {
            ++$copy;
        }
    }
}
