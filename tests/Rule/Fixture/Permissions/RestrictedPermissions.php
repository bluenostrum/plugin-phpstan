<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Permissions;

use Closure;

final class RestrictedPermissions
{
    public function file(string $path): bool
    {
        return chmod($path, 0o640);
    }

    public function directory(string $path): bool
    {
        return mkdir($path, 0o750, true);
    }

    // The default mode goes through the process umask, which umask() is checked for.
    public function defaultMode(string $path): bool
    {
        return mkdir($path);
    }

    public function unresolved(string $path, int $mode): bool
    {
        return chmod($path, $mode);
    }

    public function mask(): int
    {
        return umask(0o022);
    }

    public function ownerOnlyMask(): int
    {
        return umask(0o077);
    }

    public function readTheMask(): int
    {
        return umask();
    }

    public function setuid(string $path): bool
    {
        return chmod($path, 0o4755);
    }

    public function either(string $path, bool $strict): bool
    {
        return chmod($path, $strict ? 0o640 : 0o750);
    }

    public function firstClassCallable(): Closure
    {
        return chmod(...);
    }

    public function dynamicCall(string $function, string $path): mixed
    {
        return $function($path, 0o777);
    }

    public function otherFunction(string $path): bool
    {
        return touch($path, 0o777);
    }

    public function symbolicMode(string $path): bool
    {
        return chmod($path, 'a+w');
    }
}
