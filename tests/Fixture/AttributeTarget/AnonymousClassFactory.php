<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\AttributeTarget;

final class AnonymousClassFactory
{
    public function create(): object
    {
        return new #[Authenticated] class {
        };
    }
}
