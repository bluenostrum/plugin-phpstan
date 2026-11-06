<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

// A clock has to read the system clock somewhere.
class ClockImplementation implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . time());
    }
}
