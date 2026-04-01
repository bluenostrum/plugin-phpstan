<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class GotoClass
{
    public function run(): void
    {
        goto end;
        end:
    }
}
