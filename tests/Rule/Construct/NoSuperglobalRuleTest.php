<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoSuperglobalRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoSuperglobalRule> */
#[CoversClass(NoSuperglobalRule::class)]
final class NoSuperglobalRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSuperglobalRule();
    }

    #[TestDox('Allows injected dependencies')]
    public function testAllowsInjectedDependencies(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/NoSuperglobalClass.php'], []);
    }

    #[TestDox('Allows a variable variable, whose name is not written out')]
    public function testAllowsVariableVariables(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/VariableVariableClass.php'], []);
    }

    #[TestDox('Forbids superglobals')]
    public function testForbidsSuperglobals(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/SuperglobalClass.php'], [
            [
                'Use of $_GET is not allowed. Inject dependencies instead.',
                11,
            ],
            [
                'Use of $_ENV is not allowed. Inject dependencies instead.',
                16,
            ],
        ]);
    }
}
