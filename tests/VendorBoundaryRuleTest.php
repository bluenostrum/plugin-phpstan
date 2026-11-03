<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\VendorBoundaryRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<VendorBoundaryRule> */
#[CoversClass(VendorBoundaryRule::class)]
final class VendorBoundaryRuleTest extends RuleTestCase
{
    private const string ROOT = 'Bluenostrum\PhpStan\Tests\Rule\Fixture\VendorBoundary';

    private function forbiddenMessage(string $currentModule, string $importedName, string $allowed): string
    {
        return sprintf(
            'Module %s must not import %s. Allowed vendor prefixes: %s.',
            $currentModule,
            $importedName,
            $allowed,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new VendorBoundaryRule(
            rootNamespace: self::ROOT,
            allowedVendors: [
                'Billing' => ['AcmeVendor\Payments'],
                'Ghost' => [],
            ],
            alwaysAllowed: ['SharedVendor\Assert', 'SharedVendor\Log'],
            alwaysAllowedInDev: ['TestVendor\TestKit', 'TestVendor\Faker'],
            allowedDevVendors: [
                'Billing' => ['AcmeVendor\Cache', 'AcmeVendor\Clock'],
            ],
            exemptImports: [
                'Billing' => ['AcmeVendor\Legacy\OldClient'],
            ],
        );
    }

    #[TestDox('Dev namespace gets dev vendors but not forbidden ones')]
    public function testDevNamespaceGetsDevVendorsButNotForbiddenOnes(): void
    {
        $allowed = 'SharedVendor\Assert, SharedVendor\Log, AcmeVendor\Payments, TestVendor\TestKit, TestVendor\Faker, '
            . 'AcmeVendor\Cache, AcmeVendor\Clock';

        $this->analyse(
            [__DIR__ . '/Fixture/VendorBoundary/Billing/Tests/PaymentGatewayTest.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
            ],
        );
    }

    #[TestDox('Module with empty allowlist falls back to always allowed')]
    public function testModuleWithEmptyAllowlistFallsBackToAlwaysAllowed(): void
    {
        $this->analyse(
            [__DIR__ . '/Fixture/VendorBoundary/Ghost/Service/GhostService.php'],
            [
                [
                    $this->forbiddenMessage(
                        'Ghost',
                        'AcmeVendor\Anything\Thing',
                        'SharedVendor\Assert, SharedVendor\Log',
                    ),
                    7,
                ],
            ],
        );
    }

    #[TestDox('Non-governed module is ignored')]
    public function testNonGovernedModuleIsIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/Fixture/VendorBoundary/Platform/Adapter/PlatformAdapter.php'],
            [],
        );
    }

    #[TestDox('Production code gets only production vendors')]
    public function testProductionCodeGetsOnlyProductionVendors(): void
    {
        // Allowed, exempt, internal and global imports stay silent; the
        // forbidden vendor, the segment-boundary near-miss and the dev-only
        // vendor are reported.
        $allowed = 'SharedVendor\Assert, SharedVendor\Log, AcmeVendor\Payments';

        $this->analyse(
            [__DIR__ . '/Fixture/VendorBoundary/Billing/Service/PaymentGateway.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
                [$this->forbiddenMessage('Billing', 'AcmeVendor\PaymentsExtra\Processor', $allowed), 10],
                [$this->forbiddenMessage('Billing', 'TestVendor\TestKit\TestCase', $allowed), 14],
            ],
        );
    }
}
