<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

class DateTimeInterfaceParent
{
    protected \DateTimeInterface|null $date = null;

    public function setDate(\DateTimeInterface $date): void
    {
    }

    public function getDate(): \DateTimeInterface
    {
        return new \DateTimeImmutable();
    }
}
