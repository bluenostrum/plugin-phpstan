<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\DateTime;

final class DateTimeUsage
{
    private \DateTime $createdAt;

    public function setDate(\DateTime $date): void
    {
        $this->createdAt = $date;
    }

    public function getDate(): \DateTime
    {
        return $this->createdAt;
    }
}
