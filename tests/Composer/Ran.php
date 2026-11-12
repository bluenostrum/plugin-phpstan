<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

/**
 * What a command run in process left: its status, PHPStan's output, what the command wrote, and
 * the command lines it ran with the XDEBUG_MODE they saw.
 */
final readonly class Ran
{
    /** @param list<string|non-empty-list<string>> $commands */
    public function __construct(
        public int $status,
        public string $phpstan,
        public string $messages,
        public array $commands,
        public string|false $xdebugMode,
    ) {
    }
}
