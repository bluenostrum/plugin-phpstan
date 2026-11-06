<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

// The interface is inherited from the parent class.
final class InheritedClockImplementation extends ClockImplementation
{
    public function micro(): string
    {
        return microtime();
    }
}
