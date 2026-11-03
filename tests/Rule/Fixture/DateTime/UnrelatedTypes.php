<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class UnrelatedTypes
{
    private string $name;
    private int $count;
    private \DateTimeZone $timezone;
    private \DateInterval $interval;

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTimezone(): \DateTimeZone
    {
        return $this->timezone;
    }

    public function getInterval(): \DateInterval
    {
        return $this->interval;
    }
}
