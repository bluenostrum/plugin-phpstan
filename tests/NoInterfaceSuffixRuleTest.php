<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoInterfaceSuffixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoInterfaceSuffixRule> */
final class NoInterfaceSuffixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoInterfaceSuffixRule();
    }

    public function testForbidsInterfaceSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/Naming/InterfaceSuffixedInterface.php'], [
            [
                "Interface 'Bluenostrum\PhpStan\Tests\Rule\Data\Naming\ProcessorInterface' must not use the 'Interface' suffix.",
                7,
            ],
        ]);
    }

    public function testAllowsInterfaceWithoutSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/Naming/ValidInterface.php'], []);
    }
}
