<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

final class SensitiveParameterInheritanceFixture extends Signer implements Hasher
{
    public function __construct(string $name)
    {
    }

    public function hash(string $algorithm, string $input): string
    {
        return $input;
    }

    public function sign(
        string $key,
        string $payload,
    ): string {
        return $payload;
    }

    public function rotate(string $key): void
    {
    }

    public function verify(#[SensitiveParameter] string $key, string $signature): bool
    {
        return $signature !== '';
    }
}
