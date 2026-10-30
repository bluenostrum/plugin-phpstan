<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ExtractClass
{
    public function run(array $data): void
    {
        extract($data);
    }
}
