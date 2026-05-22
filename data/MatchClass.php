<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data;

final class MatchClass
{
    public function check(int $value): string
    {
        return match ($value) {
            1 => 'one',
            default => 'other',
        };
    }
}
