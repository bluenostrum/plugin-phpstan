<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Else_;

final class EarlyReturnUsage
{
    public function check(bool $flag): string
    {
        if ($flag) {
            return 'yes';
        }

        return 'no';
    }

    public function multiple(int $value): string
    {
        if ($value === 1) {
            return 'one';
        }

        if ($value === 2) {
            return 'two';
        }

        return 'other';
    }
}
