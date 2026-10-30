<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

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
