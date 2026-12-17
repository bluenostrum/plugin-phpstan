<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Architecture;

use Bluenostrum\PhpStan\Rule\Architecture\VendorBoundaryRule;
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

    /** @var list<non-empty-string> */
    private array $alwaysAllowed = ['SharedVendor\Assert', 'SharedVendor\Log'];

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
            alwaysAllowed: $this->alwaysAllowed,
            alwaysAllowedInDev: ['TestVendor\TestKit', 'TestVendor\Faker'],
            allowedDevVendors: [
                'Billing' => ['AcmeVendor\Cache', 'AcmeVendor\Clock'],
            ],
            exemptImports: [
                'Billing' => ['AcmeVendor\Legacy\OldClient'],
            ],
        );
    }

    #[TestDox('A file in the module namespace itself is checked')]
    public function testAFileInTheModuleNamespaceItselfIsChecked(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/VendorBoundary/Billing/BillingFacade.php'],
            [
                [
                    $this->forbiddenMessage(
                        'Billing',
                        'AcmeVendor\Mailer\Mailer',
                        'SharedVendor\Assert, SharedVendor\Log, AcmeVendor\Payments',
                    ),
                    7,
                ],
            ],
        );
    }

    #[TestDox('Dev namespace gets dev vendors but not forbidden ones')]
    public function testDevNamespaceGetsDevVendorsButNotForbiddenOnes(): void
    {
        $allowed = 'SharedVendor\Assert, SharedVendor\Log, AcmeVendor\Payments, TestVendor\TestKit, TestVendor\Faker, '
            . 'AcmeVendor\Cache, AcmeVendor\Clock';

        $this->analyse(
            [__DIR__ . '/../Fixture/VendorBoundary/Billing/Tests/PaymentGatewayTest.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
            ],
        );
    }

    #[TestDox('Importing an allowed prefix itself is allowed')]
    public function testImportingAnAllowedPrefixItselfIsAllowed(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/VendorBoundary/Billing/Service/PrefixImport.php'], []);
    }

    #[TestDox('Imports in global code, outside the root namespace and in the root itself are ignored')]
    public function testImportsOutsideTheModulesAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/VendorBoundary/OutsideModules.php'], []);
    }

    #[TestDox('Module with empty allowlist falls back to always allowed')]
    public function testModuleWithEmptyAllowlistFallsBackToAlwaysAllowed(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/VendorBoundary/Ghost/Service/GhostService.php'],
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

    #[TestDox('A module with nothing allowed lists none')]
    public function testModuleWithNothingAllowedListsNone(): void
    {
        $this->alwaysAllowed = [];

        $this->analyse(
            [__DIR__ . '/../Fixture/VendorBoundary/Ghost/Service/GhostService.php'],
            [[$this->forbiddenMessage('Ghost', 'AcmeVendor\Anything\Thing', 'none'), 7]],
        );
    }

    #[TestDox('Non-governed module is ignored')]
    public function testNonGovernedModuleIsIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/VendorBoundary/Platform/Adapter/PlatformAdapter.php'],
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
            [__DIR__ . '/../Fixture/VendorBoundary/Billing/Service/PaymentGateway.php'],
            [
                [$this->forbiddenMessage('Billing', 'AcmeVendor\Mailer\Mailer', $allowed), 8],
                [$this->forbiddenMessage('Billing', 'AcmeVendor\PaymentsExtra\Processor', $allowed), 10],
                [$this->forbiddenMessage('Billing', 'TestVendor\TestKit\TestCase', $allowed), 14],
            ],
        );
    }
}
