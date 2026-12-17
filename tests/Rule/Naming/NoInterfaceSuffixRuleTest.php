<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Naming;

use Bluenostrum\PhpStan\Rule\Naming\NoInterfaceSuffixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoInterfaceSuffixRule> */
#[CoversClass(NoInterfaceSuffixRule::class)]
final class NoInterfaceSuffixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoInterfaceSuffixRule();
    }

    #[TestDox('Allows a class carrying the suffix')]
    public function testAllowsClassWithSuffix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/InterfaceSuffixedClass.php'], []);
    }

    #[TestDox('Allows interface without suffix')]
    public function testAllowsInterfaceWithoutSuffix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/ValidInterface.php'], []);
    }

    #[TestDox('Forbids interface suffix')]
    public function testForbidsInterfaceSuffix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/InterfaceSuffixedInterface.php'], [
            [
                "Interface 'Bluenostrum\PhpStan\Tests\Rule\Fixture\Naming\ProcessorInterface'"
                    . " must not use the 'Interface' suffix.",
                7,
            ],
        ]);
    }
}
