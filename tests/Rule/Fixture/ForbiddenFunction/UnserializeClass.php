<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class UnserializeClass
{
    public function run(string $data): mixed
    {
        return unserialize($data);
    }
}
