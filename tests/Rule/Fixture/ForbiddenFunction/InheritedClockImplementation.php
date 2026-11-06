<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class InheritedClockImplementation extends ClockImplementation
{
    public function micro(): string
    {
        return microtime();
    }
}
