<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AnonymousClass;

final class NamedClassUsage
{
    public function greet(): string
    {
        return 'hello';
    }
}
