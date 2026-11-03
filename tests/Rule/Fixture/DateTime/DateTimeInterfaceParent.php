<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

class DateTimeInterfaceParent
{
    public function setDate(\DateTimeInterface $date): void
    {
    }

    public function getDate(): \DateTimeInterface
    {
        return new \DateTimeImmutable();
    }
}
