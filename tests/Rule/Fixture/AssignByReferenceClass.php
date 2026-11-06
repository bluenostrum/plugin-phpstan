<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture;

final class AssignByReferenceClass
{
    /** @var list<int> */
    private array $values = [1, 2];

    public function run(): void
    {
        $alias = &$this->values;
        $alias[] = 3;
        $copy = $this->values;
        $copy[] = 4;
    }
}
