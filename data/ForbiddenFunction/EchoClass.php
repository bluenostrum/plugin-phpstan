<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class EchoClass
{
    public function run(): void
    {
        echo 'hello';
    }
}
