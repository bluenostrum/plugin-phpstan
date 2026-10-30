<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class DateTimeInterfaceUsage
{
    private \DateTimeInterface $createdAt;

    public function setDate(\DateTimeInterface $date): void
    {
        $this->createdAt = $date;
    }

    public function getDate(): \DateTimeInterface
    {
        return $this->createdAt;
    }
}
