<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Security;

use Bluenostrum\PhpStan\Rule\Security\NoDisabledCurlTlsVerificationRule;
use Bluenostrum\PhpStan\Rule\Security\TlsVerification;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoDisabledCurlTlsVerificationRule> */
#[CoversClass(NoDisabledCurlTlsVerificationRule::class)]
#[CoversClass(TlsVerification::class)]
final class NoDisabledCurlTlsVerificationRuleTest extends RuleTestCase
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
        return new NoDisabledCurlTlsVerificationRule();
    }

    #[TestDox('Disabled verification through curl_setopt() is reported, however the call is spelled')]
    public function testDisabledOptionsAreReported(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Tls/DisabledCurlSetopt.php'], [
            [$this->disabled('CURLOPT_SSL_VERIFYPEER'), 13],
            [$this->disabled('CURLOPT_SSL_VERIFYHOST'), 18],
            [$this->disabled('CURLOPT_PROXY_SSL_VERIFYHOST'), 23],
        ]);
    }

    #[TestDox('Enabled, unresolved and unrelated options, dynamic and first-class calls pass')]
    public function testEnabledOptionsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Tls/EnabledOptions.php'], []);
    }
}
