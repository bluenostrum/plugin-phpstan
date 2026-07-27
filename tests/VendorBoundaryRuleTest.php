<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\VendorBoundaryRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<VendorBoundaryRule> */
final class VendorBoundaryRuleTest extends RuleTestCase
{
    private const string ROOT = 'Bluenostrum\PhpStan\Tests\Rule\Data\VendorBoundary';

    #[Override]
    protected function getRule(): Rule
    {
        return new VendorBoundaryRule(
            rootNamespace: self::ROOT,
            allowedVendors: [
                'Billing' => ['AcmeVendor\Payments'],
                'Ghost' => [],
            ],
            alwaysAllowed: ['SharedVendor\Assert'],
            alwaysAllowedInDev: ['TestVendor\TestKit'],
            allowedDevVendors: [
                'Billing' => ['AcmeVendor\Cache'],
            ],
            exemptImports: [
                'Billing' => ['AcmeVendor\Legacy\OldClient'],
            ],
        );
    }

    public function testProductionCodeGetsOnlyProductionVendors(): void
    {
        // Allowed, exempt, internal and global imports stay silent; the
        // forbidden vendor, the segment-boundary near-miss and the dev-only
        // vendor are reported.
        $allowed = 'SharedVendor\Assert, AcmeVendor\Payments';

        $this->analyse(
            [__DIR__ . '/../data/VendorBoundary/Billing/Service/PaymentGateway.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
                [$this->forbiddenMessage('Billing', 'AcmeVendor\PaymentsExtra\Processor', $allowed), 10],
                [$this->forbiddenMessage('Billing', 'TestVendor\TestKit\TestCase', $allowed), 14],
            ],
        );
    }

    public function testDevNamespaceGetsDevVendorsButNotForbiddenOnes(): void
    {
        $allowed = 'SharedVendor\Assert, AcmeVendor\Payments, TestVendor\TestKit, AcmeVendor\Cache';

        $this->analyse(
            [__DIR__ . '/../data/VendorBoundary/Billing/Tests/PaymentGatewayTest.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
            ],
        );
    }

    public function testNonGovernedModuleIsIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/VendorBoundary/Platform/Adapter/PlatformAdapter.php'],
            [],
        );
    }

    public function testModuleWithEmptyAllowlistFallsBackToAlwaysAllowed(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/VendorBoundary/Ghost/Service/GhostService.php'],
            [
                [$this->forbiddenMessage('Ghost', 'AcmeVendor\Anything\Thing', 'SharedVendor\Assert'), 7],
            ],
        );
    }

    private function forbiddenMessage(string $currentModule, string $importedName, string $allowed): string
    {
        return sprintf(
            'Module %s must not import %s. Allowed vendor prefixes: %s.',
            $currentModule,
            $importedName,
            $allowed,
        );
    }
}
