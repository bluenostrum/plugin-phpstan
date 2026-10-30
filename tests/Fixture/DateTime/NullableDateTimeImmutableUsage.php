<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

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
