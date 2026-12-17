<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\SensitiveParameterForwardingRule;
use Bluenostrum\PhpStan\Rule\Security\SensitiveParameterMarker;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\EndpointMetadata;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\KeyRing;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\MessageDispatcher;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\SensitiveParameterForwardingFixture;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\SensitiveParameterNullsafeFixture;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\SensitiveParameterPassedDownFixture;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\SensitiveParameterSpreadFixture;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\Vault;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<SensitiveParameterForwardingRule> */
#[CoversClass(SensitiveParameterForwardingRule::class)]
#[CoversClass(SensitiveParameterMarker::class)]
final class SensitiveParameterForwardingRuleTest extends RuleTestCase
{
    private const string VAULT = Vault::class;

    private const string FIXTURE = SensitiveParameterForwardingFixture::class;

    private const string PASSED_DOWN_FIXTURE = SensitiveParameterPassedDownFixture::class;

    private const string METADATA = EndpointMetadata::class;

    #[Override]
    protected function getRule(): Rule
    {
        return new SensitiveParameterForwardingRule(
            reflectionProvider: $this->createReflectionProvider(),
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

    private function passedDownMessage(string $parameter, string $caller, string $target, string $callee): string
    {
        return sprintf(
            'Sensitive parameter $%s of %s is passed to the parameter $%s of %s,'
            . ' which must be marked #[\SensitiveParameter].',
            $parameter,
            $caller,
            $target,
            $callee,
        );
    }

    #[TestDox('A parameter forwarded through a nullsafe call is flagged once, not again on the call PHPStan derives')]
    public function testAParameterForwardedThroughANullsafeCallIsFlaggedOnce(): void
    {
        $message = $this->message(
            'password',
            SensitiveParameterNullsafeFixture::class . '::forwardsThroughNullsafe()',
            'secret',
            self::VAULT . '::store()',
        );

        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterNullsafeFixture.php'],
            [[$message, 11]],
        );
    }

    #[TestDox('A sensitive parameter spread into several unmarked parameters is flagged for each')]
    public function testASensitiveParameterSpreadIntoSeveralUnmarkedParametersIsFlaggedForEach(): void
    {
        $caller = SensitiveParameterSpreadFixture::class . '::spreadsIntoSeveralUnmarked()';

        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterSpreadFixture.php'],
            [
                [$this->passedDownMessage('secrets', $caller, 'key', KeyRing::class . '::verify()'), 14],
                [$this->passedDownMessage('secrets', $caller, 'signature', KeyRing::class . '::verify()'), 14],
            ],
        );
    }

    #[TestDox('Calls outside a function and calls whose parameters are not known pass')]
    public function testCallsWhoseParametersAreNotKnownPass(): void
    {
        // A dynamic or unknown function, method, static method or class, an
        // argument named after no parameter and a call outside any function.
        $this->analyse([__DIR__ . '/../Fixture/Sensitive/SensitiveParameterUnresolvedFixture.php'], []);
    }

    #[TestDox('Parameters forwarded unmarked into sensitive parameters are flagged')]
    public function testParametersForwardedUnmarkedIntoSensitiveParametersAreFlagged(): void
    {
        // A marked caller, an unmarked target, a local, a variable variable,
        // a closure's own parameter, also one shadowing the method's, and a
        // first-class callable pass. An argument reaching several sensitive
        // parameters is reported once, and an argument after a marked one
        // passed into a built-in is still checked. Built-ins are matched
        // by the marks php-src's stubs declare, whether or not the running
        // PHP loads the extension (ldap is not loaded here), and inherited
        // methods by their declaring class; an unmarked built-in such as
        // hash() passes.
        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterForwardingFixture.php'],
            [
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsUnmarked()',
                        'secret',
                        self::VAULT . '::store()',
                    ),
                    16,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsByName()',
                        'secret',
                        self::VAULT . '::store()',
                    ),
                    21,
                ],
                [
                    $this->message(
                        'first',
                        self::FIXTURE . '::forwardsIntoVariadic()',
                        'secrets',
                        self::VAULT . '::seal()',
                    ),
                    26,
                ],
                [
                    $this->message(
                        'second',
                        self::FIXTURE . '::forwardsIntoVariadic()',
                        'secrets',
                        self::VAULT . '::seal()',
                    ),
                    26,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoConstructor()',
                        'secret',
                        self::VAULT . '::__construct()',
                    ),
                    31,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoBuiltIn()',
                        'password',
                        'password_hash()',
                    ),
                    36,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsFromArrowFunction()',
                        'secret',
                        self::VAULT . '::store()',
                    ),
                    41,
                ],
                [
                    $this->message(
                        'key',
                        self::FIXTURE . '::forwardsIntoBuiltInByName()',
                        'key',
                        'hash_hmac()',
                    ),
                    75,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoBuiltInConstructor()',
                        'password',
                        'PDO::__construct()',
                    ),
                    80,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoInheritedBuiltInMethod()',
                        'password',
                        'PDO::connect()',
                    ),
                    85,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoUserSubclassOfBuiltIn()',
                        'password',
                        'PDO::__construct()',
                    ),
                    90,
                ],
                [
                    $this->message(
                        'password',
                        self::FIXTURE . '::forwardsIntoBuiltInOfAnUnloadedExtension()',
                        'password',
                        'ldap_bind()',
                    ),
                    105,
                ],
                [
                    $this->message(
                        'secrets',
                        self::FIXTURE . '::spreadsUnmarkedIntoSensitive()',
                        'secret',
                        self::VAULT . '::store()',
                    ),
                    111,
                ],
                [
                    $this->message(
                        'secrets',
                        self::FIXTURE . '::spreadsUnmarkedIntoSeveralSensitive()',
                        'old',
                        self::VAULT . '::rotate()',
                    ),
                    117,
                ],
                [
                    $this->message(
                        'key',
                        self::FIXTURE . '::forwardsUnmarkedAfterMarkedIntoBuiltIn()',
                        'key',
                        'hash_hmac()',
                    ),
                    134,
                ],
                [
                    $this->message(
                        'token',
                        'Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\forwardsFromFunction()',
                        'secret',
                        self::VAULT . '::store()',
                    ),
                    140,
                ],
            ],
        );
    }

    #[TestDox('Sensitive parameters passed into unmarked parameters are flagged')]
    public function testSensitiveParametersPassedIntoUnmarkedParametersAreFlagged(): void
    {
        // Static, method, function and constructor calls are covered, by
        // position, by name, into a variadic and spread, where every
        // parameter from the spread's position on is reached, and none
        // before it. An argument beyond the last parameter of a callee that
        // is not variadic reaches nothing. Built-ins and
        // callees declared under vendor/ pass, since the application cannot
        // mark them, as do a derived value, a copy and a closure's own
        // parameter.
        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/SensitiveParameterPassedDownFixture.php'],
            [
                [
                    $this->passedDownMessage(
                        'password',
                        self::PASSED_DOWN_FIXTURE . '::passesIntoUnmarkedStaticVariadic()',
                        'values',
                        self::METADATA . '::describe()',
                    ),
                    17,
                ],
                [
                    $this->passedDownMessage(
                        'parameters',
                        self::PASSED_DOWN_FIXTURE . '::passesByNameIntoUnmarked()',
                        'parameters',
                        self::METADATA . '::getHydrationSource()',
                    ),
                    24,
                ],
                [
                    $this->passedDownMessage(
                        'parameters',
                        self::PASSED_DOWN_FIXTURE . '::passesIntoUnmarkedConstructor()',
                        'defaults',
                        self::METADATA . '::__construct()',
                    ),
                    29,
                ],
                [
                    $this->passedDownMessage(
                        'password',
                        self::PASSED_DOWN_FIXTURE . '::passesIntoUnmarkedFunction()',
                        'value',
                        'Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\record()',
                    ),
                    34,
                ],
                [
                    $this->passedDownMessage(
                        'password',
                        self::PASSED_DOWN_FIXTURE . '::passesFromArrowFunction()',
                        'value',
                        'Bluenostrum\PhpStan\Tests\Rule\Fixture\Sensitive\record()',
                    ),
                    39,
                ],
                [
                    $this->passedDownMessage(
                        'secrets',
                        self::PASSED_DOWN_FIXTURE . '::spreadsIntoPartlyMarked()',
                        'label',
                        self::VAULT . '::store()',
                    ),
                    45,
                ],
                [
                    $this->passedDownMessage(
                        'secrets',
                        self::PASSED_DOWN_FIXTURE . '::spreadsIntoMarkedThenUnmarked()',
                        'note',
                        self::VAULT . '::annotate()',
                    ),
                    57,
                ],
            ],
        );
    }

    #[TestDox('The hydration source leak is flagged')]
    public function testTheHydrationSourceLeakIsFlagged(): void
    {
        // A reproduction of the framework's MessageDispatcher::dispatch(),
        // which handed its marked $parameters to an unmarked
        // EndpointMetadata::getHydrationSource().
        $this->analyse(
            [__DIR__ . '/../Fixture/Sensitive/MessageDispatcher.php'],
            [
                [
                    $this->passedDownMessage(
                        'parameters',
                        MessageDispatcher::class . '::dispatch()',
                        'parameters',
                        self::METADATA . '::getHydrationSource()',
                    ),
                    22,
                ],
            ],
        );
    }
}
