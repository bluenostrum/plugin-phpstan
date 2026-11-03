<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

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
