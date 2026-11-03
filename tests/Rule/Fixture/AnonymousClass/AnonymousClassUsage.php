<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AnonymousClass;

use Stringable;

final class AnonymousClassUsage
{
    public function create(): Stringable
    {
        return new class implements Stringable {
            public function __toString(): string
            {
                return 'anonymous';
            }
        };
    }
}
