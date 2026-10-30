<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class Utf8EncodeDecodeClass
{
    public function encode(string $data): string
    {
        return utf8_encode($data);
    }

    public function decode(string $data): string
    {
        return utf8_decode($data);
    }
}
