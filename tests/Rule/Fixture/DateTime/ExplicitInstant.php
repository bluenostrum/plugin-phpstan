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

    public function relative(): DateTimeImmutable
    {
        return new DateTimeImmutable('tomorrow');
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
