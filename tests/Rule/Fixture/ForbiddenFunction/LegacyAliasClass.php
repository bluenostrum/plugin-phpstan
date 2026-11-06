<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class LegacyAliasClass
{
    /** @param list<string> $parts */
    public function joined(array $parts): string
    {
        return join(',', $parts);
    }

    public function chopped(string $value): string
    {
        return chop($value);
    }

    /** @param array<mixed> $values */
    public function sized(array $values): int
    {
        return sizeof($values);
    }

    /** @param array<mixed> $values */
    public function current(array $values): mixed
    {
        return pos($values);
    }

    /** @param array<mixed> $values */
    public function hasKey(string $key, array $values): bool
    {
        return key_exists($key, $values);
    }

    public function fromNeedle(string $haystack): string|false
    {
        return strchr($haystack, 'a');
    }

    public function double(string $value): float
    {
        return doubleval($value);
    }

    public function integer(mixed $value): bool
    {
        return is_integer($value);
    }

    public function long(mixed $value): bool
    {
        return is_long($value);
    }

    public function decimal(mixed $value): bool
    {
        return is_double($value);
    }

    public function writeable(string $path): bool
    {
        return is_writeable($path);
    }

    /** @param resource $stream */
    public function written($stream): int|false
    {
        return fputs($stream, 'data');
    }

    public function free(string $directory): float|false
    {
        return diskfreespace($directory);
    }

    /** @param resource $stream */
    public function timeout($stream): bool
    {
        return socket_set_timeout($stream, 30);
    }
}
