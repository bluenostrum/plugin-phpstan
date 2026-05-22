<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class NoDebugStatementClass
{
    public function log(string $value): void
    {
        echo $value;
    }
}
