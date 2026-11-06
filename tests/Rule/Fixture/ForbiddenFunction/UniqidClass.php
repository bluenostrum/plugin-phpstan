<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class UniqidClass
{
    public function id(): string
    {
        return uniqid();
    }
}
