<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

abstract class Signer
{
    public function __construct(#[SensitiveParameter] string $key)
    {
    }

    public function sign(#[SensitiveParameter] string $key, string $payload): string
    {
        return $payload;
    }

    public function verify(#[SensitiveParameter] string $key, string $signature): bool
    {
        return $signature !== '';
    }

    private function rotate(#[SensitiveParameter] string $key): void
    {
    }
}
