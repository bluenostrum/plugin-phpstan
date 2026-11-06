<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\DateTime;

use DateTimeImmutable;

final class OffsetClock extends SystemClock
{
    public function tomorrow(): DateTimeImmutable
    {
        return new DateTimeImmutable()->modify('+1 day');
    }
}
