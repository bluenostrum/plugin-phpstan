<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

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

    public function usingLcgValue(): float
    {
        return lcg_value();
    }

    public function usingGetRandMax(): int
    {
        return getrandmax();
    }

    public function usingMtGetRandMax(): int
    {
        return mt_getrandmax();
    }

    /** @param positive-int $length */
    public function usingOpensslRandomPseudoBytes(int $length): string|false
    {
        return openssl_random_pseudo_bytes($length);
    }
}
