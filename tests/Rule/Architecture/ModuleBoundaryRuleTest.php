<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Architecture;

use Bluenostrum\PhpStan\Rule\Architecture\ModuleBoundaryRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<ModuleBoundaryRule> */
#[CoversClass(ModuleBoundaryRule::class)]
final class ModuleBoundaryRuleTest extends RuleTestCase
{
    private const string ROOT = 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ModuleBoundary';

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

    #[TestDox('A file in the module namespace itself is checked')]
    public function testAFileInTheModuleNamespaceItselfIsChecked(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Catalog/CatalogFacade.php'],
            [[$this->forbiddenMessage('Catalog', 'Billing', 'Billing\Entity\Invoice', 'Authorization'), 8]],
        );
    }

    #[TestDox('Allowed dependencies are listed in the message')]
    public function testAllowedDependenciesAreListedInTheMessage(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Billing/Service/BillingService.php'],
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

    #[TestDox('Forbidden edge is reported and allowed imports are ignored')]
    public function testForbiddenEdgeIsReportedAndAllowedImportsAreIgnored(): void
    {
        // Same-module, allowed-edge, non-governed-module and vendor imports must stay silent.
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Catalog/Service/CatalogService.php'],
            [[$this->forbiddenMessage('Catalog', 'Billing', 'Billing\Entity\Invoice', 'Authorization'), 8]],
        );
    }

    #[TestDox('Imports from a non-governed module are ignored')]
    public function testImportsFromANonGovernedModuleAreIgnored(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Platform/Adapter/PlatformAdapter.php'],
            [],
        );
    }

    #[TestDox('Imports in global code, outside the root namespace and in the root itself are ignored')]
    public function testImportsOutsideTheModulesAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ModuleBoundary/OutsideModules.php'], []);
    }

    #[TestDox('Known debt exemption is honored but other imports are not')]
    public function testKnownDebtExemptionIsHonoredButOtherImportsAreNot(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Account/CommandHandler/VerifyThing.php'],
            [
                [
                    $this->forbiddenMessage(
                        'Account',
                        'Authentication',
                        'Authentication\Service\OtherService',
                        'Authorization',
                    ),
                    8,
                ],
            ],
        );
    }

    #[TestDox('Module with no allowed dependencies reports none')]
    public function testModuleWithNoAllowedDependenciesReportsNone(): void
    {
        $this->analyse(
            [__DIR__ . '/../Fixture/ModuleBoundary/Ghost/Service/GhostService.php'],
            [[$this->forbiddenMessage('Ghost', 'Billing', 'Billing\Entity\Invoice', 'none'), 7]],
        );
    }
}
