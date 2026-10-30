<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Else_;

final class ElseIfUsage
{
    public function check(int $value): string
    {
        if ($value === 1) {
            return 'one';
        } elseif ($value === 2) {
            return 'two';
        }

        return 'other';
    }
}
