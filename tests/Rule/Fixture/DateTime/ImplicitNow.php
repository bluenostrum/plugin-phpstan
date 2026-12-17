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
    public function tomorrow(): DateTimeImmutable
    {
        return new DateTimeImmutable('tomorrow');
    }

    public function relative(): DateTimeImmutable
    {
        return new DateTimeImmutable('+1 day');
    }

    public function time(): DateTimeImmutable
    {
        return new DateTimeImmutable('12:00');
    }

    public function noYear(): DateTimeImmutable
    {
        return new DateTimeImmutable('1 January');
    }

    public function weekday(): DateTimeImmutable
    {
        return new DateTimeImmutable('next monday');
    }

    public function eitherRelative(bool $early): DateTimeImmutable
    {
        return new DateTimeImmutable($early ? 'today' : 'now');
    }
}
