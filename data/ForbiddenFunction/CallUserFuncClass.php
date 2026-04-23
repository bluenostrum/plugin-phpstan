<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule\Data\ForbiddenFunction;

final class CallUserFuncClass
{
    public function run(callable $callback): mixed
    {
        return call_user_func($callback);
    }
}
