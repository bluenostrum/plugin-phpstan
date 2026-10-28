<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive;

use SensitiveParameter;

final class SensitiveParameterForwardingFixture
{
    public function forwardsUnmarked(Vault $vault, string $password): void
    {
        $vault->store('label', $password);
    }

    public function forwardsByName(Vault $vault, string $password): void
    {
        $vault->store(secret: $password, label: 'label');
    }

    public function forwardsIntoVariadic(string $first, string $second): void
    {
        Vault::seal($first, $second);
    }

    public function forwardsIntoConstructor(string $password): Vault
    {
        return new Vault($password);
    }

    public function forwardsIntoBuiltIn(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function forwardsFromArrowFunction(Vault $vault, string $password): callable
    {
        return static fn () => $vault->store('label', $password);
    }

    public function forwardsMarked(Vault $vault, #[SensitiveParameter] string $password): void
    {
        $vault->store('label', $password);
    }

    public function forwardsIntoUnmarkedPosition(Vault $vault, string $label): void
    {
        $vault->store($label, 'literal');
    }

    public function forwardsALocal(Vault $vault): void
    {
        $password = 'local';

        $vault->store('label', $password);
    }

    public function forwardsAClosureParameter(Vault $vault): callable
    {
        return static function (string $password) use ($vault): void {
            $vault->store('label', $password);
        };
    }

    public function forwardsAsFirstClassCallable(Vault $vault): callable
    {
        return $vault->store(...);
    }
}

function forwardsFromFunction(Vault $vault, string $token): void
{
    $vault->store('label', $token);
}
