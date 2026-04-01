<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class NoDebugStatementClass
{
    public function log(string $value): void
    {
        echo $value;
    }
}
