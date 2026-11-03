<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class CallUserFuncClass
{
    public function run(callable $callback): mixed
    {
        return call_user_func($callback);
    }
}
