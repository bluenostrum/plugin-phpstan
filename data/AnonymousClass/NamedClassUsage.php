<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\AnonymousClass;

final class NamedClassUsage
{
    public function greet(): string
    {
        return 'hello';
    }
}
