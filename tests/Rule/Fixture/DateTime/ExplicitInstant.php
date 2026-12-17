<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

use ArrayObject;
use DateTimeImmutable;

final class ExplicitInstant
{
    public function absolute(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-11-06 12:00:00');
    }

    public function relativeToADate(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-11-06 +1 day');
    }

    public function yearZero(): DateTimeImmutable
    {
        return new DateTimeImmutable('0000-01-01');
    }

    public function timestamp(): DateTimeImmutable
    {
        return new DateTimeImmutable('@1700000000');
    }

    public function rejected(): DateTimeImmutable
    {
        return new DateTimeImmutable('garbage');
    }

    public function unresolved(string $instant): DateTimeImmutable
    {
        return new DateTimeImmutable($instant);
    }

    public function sometimesNow(bool $now): DateTimeImmutable
    {
        return new DateTimeImmutable($now ? 'now' : '2026-11-06');
    }

    public function otherClass(): ArrayObject
    {
        return new ArrayObject();
    }

    public function dynamicClass(string $class): object
    {
        return new $class();
    }
}
