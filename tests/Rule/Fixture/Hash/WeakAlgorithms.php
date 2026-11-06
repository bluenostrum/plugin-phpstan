<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Hash;

final class WeakAlgorithms
{
    public function plain(string $data): string
    {
        return hash('md5', $data);
    }

    public function miscased(string $data): string
    {
        return hash('SHA1', $data);
    }

    public function named(string $data, string $key): string
    {
        return hash_hmac(data: $data, key: $key, algo: 'sha1');
    }

    public function checksum(string $path): string
    {
        return hash_file('crc32b', $path);
    }

    public function either(string $data, bool $legacy): string
    {
        return hash($legacy ? 'md5' : 'sha256', $data);
    }

    public function viaFunctionNameCase(string $data): string
    {
        return HASH('md4', $data);
    }

    public function strongFirst(string $data, bool $legacy): string
    {
        return hash($legacy ? 'gost' : 'md5', $data);
    }

    public function bothWeak(string $data, bool $legacy): string
    {
        return hash($legacy ? 'md5' : 'sha1', $data);
    }
}
