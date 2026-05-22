<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class ExtractClass
{
    public function run(array $data): void
    {
        extract($data);
    }
}
