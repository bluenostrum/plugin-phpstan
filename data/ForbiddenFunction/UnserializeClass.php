<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class UnserializeClass
{
    public function run(string $data): mixed
    {
        return unserialize($data);
    }
}
