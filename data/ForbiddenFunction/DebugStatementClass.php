<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class DebugStatementClass
{
    public function dump(string $value): void
    {
        var_dump($value);
    }

    public function printIt(string $value): void
    {
        print_r($value);
    }
}
