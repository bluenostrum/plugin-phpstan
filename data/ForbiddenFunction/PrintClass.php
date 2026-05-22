<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class PrintClass
{
    public function run(): void
    {
        print 'hello';
    }
}
