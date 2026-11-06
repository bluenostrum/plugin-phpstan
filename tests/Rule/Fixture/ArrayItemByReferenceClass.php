<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class ArrayItemByReferenceClass
{
    public function run(): void
    {
        $first = 1;
        $second = 2;

        $built = [&$first, 'key' => &$second];
        [&$destructured] = $built;
        $plain = [$first, 'key' => $second];

        ++$destructured;
        $plain[] = 3;
    }
}
