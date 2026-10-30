<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction;

final class NoSuperglobalClass
{
    public function __construct(private string $appEnv)
    {
    }

    public function getEnv(): string
    {
        return $this->appEnv;
    }
}
