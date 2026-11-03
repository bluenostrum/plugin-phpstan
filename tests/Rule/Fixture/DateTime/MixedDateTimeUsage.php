<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

final class MixedDateTimeUsage
{
    private ?\DateTime $nullable = null;
    private \DateTimeImmutable|\DateTimeZone $immutableOrZone;
    private \DateTime $other;

    public function convert(string $label, \DateTime $date): \DateTime
    {
        return $date;
    }
}
