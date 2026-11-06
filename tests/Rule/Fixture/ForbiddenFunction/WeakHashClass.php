<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class WeakHashClass
{
    public function md5(string $data): string
    {
        return md5($data);
    }

    public function sha1(string $data): string
    {
        return sha1($data);
    }
}
