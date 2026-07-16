<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ModuleBoundaryRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

use function sprintf;

/** @extends RuleTestCase<ModuleBoundaryRule> */
final class ModuleBoundaryRuleTest extends RuleTestCase
{
    private const string ROOT = 'Bluenostrum\PhpStan\Tests\Rule\Data\ModuleBoundary';

    #[Override]
    protected function getRule(): Rule
    {
        return new ModuleBoundaryRule(
            rootNamespace: self::ROOT,
            allowedDependencies: [
                'Account' => ['Authorization'],
                'Authentication' => ['Account', 'Authorization'],
                'Authorization' => ['Account'],
                'Billing' => ['Account', 'Authorization', 'Catalog'],
                'Catalog' => ['Authorization'],
                'Ghost' => [],
            ],
            exemptImports: [
                'Account' => [self::ROOT . '\Authentication\Service\FailedLoginTracker'],
            ],
        );
    }

    public function testForbiddenEdgeIsReportedAndAllowedImportsAreIgnored(): void
    {
        // Same-module, allowed-edge, non-governed-module and vendor imports must stay silent.
        $this->analyse(
            [__DIR__ . '/../data/ModuleBoundary/Catalog/Service/CatalogService.php'],
            [[$this->forbiddenMessage('Catalog', 'Billing', 'Billing\Entity\Invoice', 'Authorization'), 8]],
        );
    }

    public function testKnownDebtExemptionIsHonoredButOtherImportsAreNot(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/ModuleBoundary/Account/CommandHandler/VerifyThing.php'],
            [
                [
                    $this->forbiddenMessage('Account', 'Authentication', 'Authentication\Service\OtherService', 'Authorization'),
                    8,
                ],
            ],
        );
    }

    public function testImportsFromANonGovernedModuleAreIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/ModuleBoundary/Platform/Adapter/PlatformAdapter.php'],
            [],
        );
    }

    public function testModuleWithNoAllowedDependenciesReportsNone(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/ModuleBoundary/Ghost/Service/GhostService.php'],
            [[$this->forbiddenMessage('Ghost', 'Billing', 'Billing\Entity\Invoice', 'none'), 7]],
        );
    }

    public function testAllowedDependenciesAreListedInTheMessage(): void
    {
        $this->analyse(
            [__DIR__ . '/../data/ModuleBoundary/Billing/Service/BillingService.php'],
            [
                [
                    $this->forbiddenMessage(
                        'Billing',
                        'Authentication',
                        'Authentication\Service\Something',
                        'Account, Authorization, Catalog',
                    ),
                    8,
                ],
            ],
        );
    }

    private function forbiddenMessage(
        string $currentModule,
        string $importedModule,
        string $importedSuffix,
        string $allowed,
    ): string {
        return sprintf(
            'Module %s must not depend on module %s (imports %s). Allowed dependencies: %s.',
            $currentModule,
            $importedModule,
            self::ROOT . '\\' . $importedSuffix,
            $allowed,
        );
    }
}
