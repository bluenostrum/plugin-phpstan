<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\DateTime;

final class DateTimeMultipleViolations
{
    private \DateTime $createdAt;
    private \DateTime $updatedAt;

    public function setDates(string $name, \DateTime $createdAt, \DateTime $updatedAt): void
    {
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getName(): string
    {
        return 'test';
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTime
    {
        return $this->updatedAt;
    }
}
