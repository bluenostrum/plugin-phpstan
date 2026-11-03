<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenAttribute;

final class ClassWithoutForbiddenAttribute
{
    public function toString(): string
    {
        return '';
    }
}
