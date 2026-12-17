<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Test;

use Bluenostrum\PhpStan\Rule\Test\NoTestImportRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoTestImportRule> */
#[CoversClass(NoTestImportRule::class)]
final class NoTestImportRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoTestImportRule();
    }

    #[TestDox('Test code may import test code and production code')]
    public function testAllowsImportsInTestCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestImport/TestImportingTests.php'], []);
    }

    #[TestDox('Code outside any namespace counts as production code')]
    public function testReportsTestImportOutsideNamespace(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestImport/GlobalImportingTests.php'], [
            [
                'Production code must not import test code (imports '
                    . 'Acme\Tests\Billing\Mock\InMemoryInvoiceRepository).',
                5,
            ],
        ]);
    }

    #[TestDox('Importing a class, namespace or function with a Tests segment is reported, a mere Tests prefix is not')]
    public function testReportsTestImportsInProductionCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestImport/ProductionImportingTests.php'], [
            [
                'Production code must not import test code (imports '
                    . 'Acme\Tests\Billing\Mock\InMemoryInvoiceRepository).',
                8,
            ],
            [
                'Production code must not import test code (imports Acme\Billing\Tests).',
                10,
            ],
            [
                'Production code must not import test code (imports Acme\Tests\Billing\fixtureInvoice).',
                12,
            ],
        ]);
    }
}
