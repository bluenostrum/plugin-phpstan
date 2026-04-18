<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoSuperglobalRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSuperglobalRule> */
final class NoSuperglobalRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoSuperglobalRule();
    }

    public function testForbidsSuperglobals(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/SuperglobalClass.php'], [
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

    public function testAllowsInjectedDependencies(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoSuperglobalClass.php'], []);
    }
}
