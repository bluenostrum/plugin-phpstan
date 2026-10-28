<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\SensitiveParameterForwardingRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive\SensitiveParameterForwardingFixture;
use Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive\Vault;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<SensitiveParameterForwardingRule> */
final class SensitiveParameterForwardingRuleTest extends RuleTestCase
{
    private const string VAULT = Vault::class;

    private const string FIXTURE = SensitiveParameterForwardingFixture::class;

    #[Override]
    protected function getRule(): Rule
    {
        return new SensitiveParameterForwardingRule(
            reflectionProvider: $this->createReflectionProvider(),
        );
    }

    public function testParametersForwardedUnmarkedIntoSensitiveParametersAreFlagged(): void
    {
        // A marked caller, an unmarked target, a local, a closure's own
        // parameter and a first-class callable pass. Built-ins are matched
        // by the marks php-src's stubs declare, whether or not the running
        // PHP loads the extension (ldap is not loaded here), and inherited
        // methods by their declaring class; an unmarked built-in such as
        // hash() passes.
        $this->analyse(
            [__DIR__ . '/../data/Sensitive/SensitiveParameterForwardingFixture.php'],
            [
                [$this->message('password', self::FIXTURE . '::forwardsUnmarked()', 'secret', self::VAULT . '::store()'), 16],
                [$this->message('password', self::FIXTURE . '::forwardsByName()', 'secret', self::VAULT . '::store()'), 21],
                [$this->message('first', self::FIXTURE . '::forwardsIntoVariadic()', 'secrets', self::VAULT . '::seal()'), 26],
                [$this->message('second', self::FIXTURE . '::forwardsIntoVariadic()', 'secrets', self::VAULT . '::seal()'), 26],
                [$this->message('password', self::FIXTURE . '::forwardsIntoConstructor()', 'secret', self::VAULT . '::__construct()'), 31],
                [$this->message('password', self::FIXTURE . '::forwardsIntoBuiltIn()', 'password', 'password_hash()'), 36],
                [$this->message('password', self::FIXTURE . '::forwardsFromArrowFunction()', 'secret', self::VAULT . '::store()'), 41],
                [$this->message('key', self::FIXTURE . '::forwardsIntoBuiltInByName()', 'key', 'hash_hmac()'), 75],
                [$this->message('password', self::FIXTURE . '::forwardsIntoBuiltInConstructor()', 'password', 'PDO::__construct()'), 80],
                [$this->message('password', self::FIXTURE . '::forwardsIntoInheritedBuiltInMethod()', 'password', 'PDO::connect()'), 85],
                [$this->message('password', self::FIXTURE . '::forwardsIntoUserSubclassOfBuiltIn()', 'password', 'PDO::__construct()'), 90],
                [$this->message('password', self::FIXTURE . '::forwardsIntoBuiltInOfAnUnloadedExtension()', 'password', 'ldap_bind()'), 105],
                [$this->message('token', 'Bluenostrum\PhpStan\Tests\Rule\Data\Sensitive\forwardsFromFunction()', 'secret', self::VAULT . '::store()'), 111],
            ],
        );
    }

    private function message(string $parameter, string $caller, string $target, string $callee): string
    {
        return sprintf(
            'Parameter $%s of %s is passed to the sensitive parameter $%s of %s'
            . ' and must be marked #[\SensitiveParameter].',
            $parameter,
            $caller,
            $target,
            $callee,
        );
    }
}
