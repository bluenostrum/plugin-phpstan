<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\DateTime;

final class NullableDateTimeImmutableUsage
{
    private ?\DateTimeImmutable $createdAt;

    public function setDate(?\DateTimeImmutable $date): void
    {
        $this->createdAt = $date;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }
}
