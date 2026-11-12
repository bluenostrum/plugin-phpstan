<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

/** What a command run in process left: its status, PHPStan's output, and what the command wrote. */
final readonly class Ran
{
    public function __construct(public int $status, public string $phpstan, public string $messages)
    {
    }
}
