<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

final class SensitiveParameterNullsafeFixture
{
    public function forwardsThroughNullsafe(Vault|null $vault, string $password): void
    {
        $vault?->store('label', $password);
    }
}
