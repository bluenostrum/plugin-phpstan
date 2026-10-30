<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class DateTimeImmutableSubclassUsage
{
    private CustomDateTimeImmutable $createdAt;

    public function setDate(CustomDateTimeImmutable $date): void
    {
        $this->createdAt = $date;
    }

    public function getDate(): CustomDateTimeImmutable
    {
        return $this->createdAt;
    }
}
