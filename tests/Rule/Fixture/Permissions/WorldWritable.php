<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Permissions;

final class WorldWritable
{
    public function everything(string $path): bool
    {
        return chmod($path, 0o777);
    }

    public function directory(string $path): bool
    {
        return mkdir($path, 0o666, true);
    }

    public function named(string $path): bool
    {
        return chmod(filename: $path, permissions: 0o666);
    }

    public function noMask(): int
    {
        return umask(0);
    }

    public function weakMask(): int
    {
        return umask(mask: 0o001);
    }

    public function legacy(string $path): bool
    {
        return \chmod($path, 0777);
    }

    public function sometimes(string $path, bool $open): bool
    {
        return chmod($path, $open ? 0o777 : 0o640);
    }

    public function safeFirst(string $path, bool $open, bool $wide): bool
    {
        return chmod($path, $open ? 0o640 : ($wide ? 0o777 : 0o750));
    }

    public function bothOpen(string $path, bool $open): bool
    {
        return chmod($path, $open ? 0o777 : 0o666);
    }
}
