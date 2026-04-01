<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class SwitchClass
{
    public function check(int $value): string
    {
        switch ($value) {
            case 1:
                return 'one';
            default:
                return 'other';
        }
    }
}
