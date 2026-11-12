<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

new Vault('outside any function');

final class SensitiveParameterUnresolvedFixture
{
    public function forwardsWhereNoParameterIsKnown(
        Vault $vault,
        callable $callback,
        string $method,
        string $class,
        string $secret,
    ): void {
        $vault->annotate(unknown: $secret);
        $callback($secret);
        unknown_sink($secret);
        $vault->$method($secret);
        Vault::$method($secret);
        new $class($secret);
        new UnknownVault($secret);
        Vault::unknown($secret);
    }
}
