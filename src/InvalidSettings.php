<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use RuntimeException;

use function implode;
use function sprintf;

/**
 * Thrown when the project's composer.json would weaken the shared PHPStan configuration, with
 * every problem at once, one line each with its fix. The phpstan command stops with it before it
 * writes phpstan.neon, and an install reports it as a warning.
 */
final class InvalidSettings extends RuntimeException
{
    /** @param non-empty-list<string> $problems */
    public static function of(string $file, array $problems): self
    {
        return new self(sprintf(
            "%s weakens the PHPStan configuration:\n- %s",
            $file,
            implode("\n- ", $problems),
        ));
    }
}
