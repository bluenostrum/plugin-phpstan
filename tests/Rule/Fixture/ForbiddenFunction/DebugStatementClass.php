<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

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
