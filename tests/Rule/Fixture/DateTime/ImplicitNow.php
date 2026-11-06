<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

use DateTimeImmutable;
use DateTimeImmutable as Instant;
use DateTimeZone;

final class ImplicitNow
{
    public function noArgument(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }

    public function nullArgument(): DateTimeImmutable
    {
        return new DateTimeImmutable(null);
    }

    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(' NOW ');
    }

    public function emptyString(): DateTimeImmutable
    {
        return new DateTimeImmutable('');
    }

    public function onlyTheZone(): DateTimeImmutable
    {
        return new DateTimeImmutable(timezone: new DateTimeZone('UTC'));
    }

    public function namedNow(): DateTimeImmutable
    {
        return new DateTimeImmutable(datetime: 'now');
    }

    public function aliased(): Instant
    {
        return new Instant();
    }

    public function miscased(): DateTimeImmutable
    {
        return new \datetimeimmutable();
    }
}
