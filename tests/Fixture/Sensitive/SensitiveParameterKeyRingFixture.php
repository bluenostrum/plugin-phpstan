<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

final class SensitiveParameterKeyRingFixture extends Signer implements Labelled, KeyRing, Hasher
{
    public function __construct(string $label, string $secret)
    {
    }

    public function hash(string $algorithm, string $input): string
    {
        return $input;
    }

    public function verify(string $key, string $signature): bool
    {
        return $signature !== '';
    }

    public function exchange(#[SensitiveParameter] string $old, string $new): void
    {
    }

    public function rekey(string $old, string $new): void
    {
    }
}
