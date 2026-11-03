<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

interface KeyRing
{
    public function __construct(string $label, #[SensitiveParameter] string $secret);

    public function verify(string $key, string $signature): bool;

    public function exchange(#[SensitiveParameter] string $old, #[SensitiveParameter] string $new): void;

    public function rekey(#[SensitiveParameter] string $old, #[SensitiveParameter] string $new): void;
}
