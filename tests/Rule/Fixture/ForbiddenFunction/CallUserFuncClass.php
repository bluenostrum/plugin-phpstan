<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class CallUserFuncClass
{
    public function run(callable $callback): mixed
    {
        return call_user_func($callback);
    }

    public function forward(callable $callback): mixed
    {
        return forward_static_call($callback);
    }

    /** @param array<mixed> $arguments */
    public function forwardArray(callable $callback, array $arguments): mixed
    {
        return forward_static_call_array($callback, $arguments);
    }
}
