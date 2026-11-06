<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class OutputClass
{
    public function formatted(): int
    {
        return printf('%s', 'value');
    }

    public function formattedArray(): int
    {
        return vprintf('%s', ['value']);
    }
}
