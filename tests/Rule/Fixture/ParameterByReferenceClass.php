<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ParameterByReferenceClass
{
    /** @param list<int> $values */
    public function method(array &$values, int $copy): void
    {
        $values[] = $copy;
    }

    public function closure(): callable
    {
        return static function (int &$counter): void {
            ++$counter;
        };
    }
}
