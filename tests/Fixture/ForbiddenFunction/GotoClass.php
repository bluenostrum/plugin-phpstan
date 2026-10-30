<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class GotoClass
{
    public function run(): void
    {
        goto end;
        end:
    }
}
