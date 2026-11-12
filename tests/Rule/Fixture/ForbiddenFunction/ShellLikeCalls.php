<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class ShellLikeCalls
{
    public function dynamicCall(string $function, string $command): mixed
    {
        return $function($command);
    }

    public function otherFunction(string $command): string
    {
        return escapeshellarg($command);
    }
}
