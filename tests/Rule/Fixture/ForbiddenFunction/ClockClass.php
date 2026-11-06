<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

use DateTime;
use DateTimeImmutable;

final class ClockClass
{
    public function seconds(): int
    {
        return time();
    }

    public function micro(): string
    {
        return microtime();
    }

    public function formatted(): string
    {
        return date('Y-m-d');
    }

    public function formattedUtc(): string
    {
        return gmdate('Y-m-d');
    }

    public function part(): int
    {
        return idate('Y');
    }

    public function made(): int
    {
        return mktime(0, 0, 0, 1, 1, 2000);
    }

    public function madeUtc(): int
    {
        return gmmktime(0, 0, 0, 1, 1, 2000);
    }

    public function parsed(): int
    {
        return strtotime('tomorrow');
    }

    public function created(): DateTime
    {
        return date_create('tomorrow');
    }

    public function createdImmutable(): DateTimeImmutable
    {
        return date_create_immutable('tomorrow');
    }

    /** @return array<string, int|string> */
    public function broken(): array
    {
        return getdate();
    }

    /** @return list<int> */
    public function brokenDown(): array
    {
        return localtime();
    }

    /** @return array<string, int> */
    public function ofDay(): array
    {
        return gettimeofday();
    }

    public function legacyFormatted(): string
    {
        return strftime('%Y');
    }

    public function legacyFormattedUtc(): string
    {
        return gmstrftime('%Y');
    }
}
