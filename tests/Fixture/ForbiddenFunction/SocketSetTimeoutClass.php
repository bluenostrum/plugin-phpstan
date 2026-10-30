<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class SocketSetTimeoutClass
{
    /** @param resource $stream */
    public function run(mixed $stream): void
    {
        socket_set_timeout($stream, 30);
    }
}
