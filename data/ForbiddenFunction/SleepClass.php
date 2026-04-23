<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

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
