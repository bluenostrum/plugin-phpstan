<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\NoDisabledTlsVerificationRule;
use Bluenostrum\PhpStan\Rule\Security\TlsVerification;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoDisabledTlsVerificationRule> */
#[CoversClass(NoDisabledTlsVerificationRule::class)]
#[CoversClass(TlsVerification::class)]
final class NoDisabledTlsVerificationRuleTest extends RuleTestCase
{
    private function disabled(string $option): string
    {
        return sprintf(
            'TLS certificate verification is switched off by %s.'
            . ' Trust the server certificate through the CA bundle instead.',
            $option,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoDisabledTlsVerificationRule();
    }

    #[TestDox('Disabled verification in an options array is reported under the option name')]
    public function testDisabledOptionsAreReported(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Tls/DisabledOptionsArrays.php'], [
            [$this->disabled('CURLOPT_SSL_VERIFYPEER'), 14],
            [$this->disabled('CURLOPT_SSL_VERIFYHOST'), 15],
            [$this->disabled('CURLOPT_PROXY_SSL_VERIFYPEER'), 16],
            [$this->disabled('verify_peer'), 25],
            [$this->disabled('verify_peer_name'), 26],
            [$this->disabled('verify'), 34],
            [$this->disabled('verify_host'), 40],
        ]);
    }

    #[TestDox('Enabled, unresolved and unrelated options pass')]
    public function testEnabledOptionsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Tls/EnabledOptions.php'], []);
    }
}
