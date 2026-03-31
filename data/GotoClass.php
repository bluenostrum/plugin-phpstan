<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data;

final class GotoClass
{
    public function run(): void
    {
        goto end;
        end:
    }
}
