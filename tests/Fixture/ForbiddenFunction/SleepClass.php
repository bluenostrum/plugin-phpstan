<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class SleepClass
{
    public function run(): void
    {
        sleep(1);
    }

    public function micro(): void
    {
        usleep(1000);
    }
}
