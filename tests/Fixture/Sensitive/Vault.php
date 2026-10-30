<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use SensitiveParameter;

final class Vault
{
    public function __construct(#[SensitiveParameter] string $secret)
    {
    }

    public function store(string $label, #[SensitiveParameter] string $secret): void
    {
    }

    public static function seal(#[SensitiveParameter] string ...$secrets): void
    {
    }

    public function rotate(#[SensitiveParameter] string $old, #[SensitiveParameter] string $new): void
    {
    }

    public function annotate(#[SensitiveParameter] string $secret, string $note): void
    {
    }
}
