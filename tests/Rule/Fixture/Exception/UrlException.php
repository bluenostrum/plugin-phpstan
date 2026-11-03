<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Exception;

use RuntimeException;
use Throwable;

final class UrlException extends RuntimeException
{
    public static function fromException(Throwable $previous): self
    {
        return new self('Invalid URL', 0, $previous);
    }

    public static function invalid(): self
    {
        return new self('Invalid URL');
    }

    public static function wrap(Throwable $previous): Throwable
    {
        return $previous;
    }
}
