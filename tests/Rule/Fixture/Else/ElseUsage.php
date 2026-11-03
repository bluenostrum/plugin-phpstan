<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Else_;

final class ElseUsage
{
    public function check(bool $flag): string
    {
        if ($flag) {
            return 'yes';
        } else {
            return 'no';
        }
    }
}
