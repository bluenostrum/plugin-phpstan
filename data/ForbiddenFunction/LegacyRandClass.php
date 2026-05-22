<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class LegacyRandClass
{
    public function usingRand(): int
    {
        return rand(1, 100);
    }

    public function usingMtRand(): int
    {
        return mt_rand(1, 100);
    }
}
