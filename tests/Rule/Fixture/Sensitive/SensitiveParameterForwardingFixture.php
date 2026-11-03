<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive;

use LDAP\Connection as LdapConnection;
use PDO;
use Pdo\Mysql;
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

    public function forwardsIntoBuiltInByName(string $data, string $key): string
    {
        return hash_hmac(algo: 'sha256', data: $data, key: $key);
    }

    public function forwardsIntoBuiltInConstructor(string $dsn, string $user, string $password): PDO
    {
        return new PDO($dsn, $user, $password);
    }

    public function forwardsIntoInheritedBuiltInMethod(string $dsn, string $user, string $password): PDO
    {
        return Mysql::connect($dsn, $user, $password);
    }

    public function forwardsIntoUserSubclassOfBuiltIn(string $dsn, string $user, string $password): Connection
    {
        return new Connection($dsn, $user, $password);
    }

    public function forwardsIntoUnmarkedBuiltIn(string $data): string
    {
        return hash('sha256', $data);
    }

    public function forwardsMarkedIntoBuiltIn(#[SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function forwardsIntoBuiltInOfAnUnloadedExtension(LdapConnection $ldap, string $dn, string $password): bool
    {
        return ldap_bind($ldap, $dn, $password);
    }

    /** @param list<string> $secrets */
    public function spreadsUnmarkedIntoSensitive(Vault $vault, array $secrets): void
    {
        $vault->store(...$secrets);
    }

    /** @param list<string> $secrets */
    public function spreadsUnmarkedIntoSeveralSensitive(Vault $vault, array $secrets): void
    {
        $vault->rotate(...$secrets);
    }

    public function forwardsAVariableVariable(Vault $vault, string $name): void
    {
        $vault->store('label', $$name);
    }

    public function forwardsAShadowingClosureParameter(Vault $vault, string $password): callable
    {
        return static function (string $password) use ($vault): void {
            $vault->store('label', $password);
        };
    }

    public function forwardsUnmarkedAfterMarkedIntoBuiltIn(#[SensitiveParameter] string $data, string $key): string
    {
        return hash_hmac('sha256', $data, $key);
    }
}

function forwardsFromFunction(Vault $vault, string $token): void
{
    $vault->store('label', $token);
}
