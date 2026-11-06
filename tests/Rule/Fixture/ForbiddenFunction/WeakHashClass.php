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

    public function md5File(string $path): string
    {
        return md5_file($path);
    }

    public function sha1File(string $path): string
    {
        return sha1_file($path);
    }

    public function crc32(string $data): int
    {
        return crc32($data);
    }

    public function crypt(string $data): string
    {
        return crypt($data, 'salt');
    }
}
