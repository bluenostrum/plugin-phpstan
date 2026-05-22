<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoDieRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoDieRule> */
final class NoDieRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoDieRule();
    }

    public function testForbidsDieAndExit(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/DieClass.php'], [
            [
                'Call to die/exit is not allowed. Throw an exception instead.',
                11,
            ],
            [
                'Call to die/exit is not allowed. Throw an exception instead.',
                16,
            ],
        ]);
    }

    public function testAllowsExceptions(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoDieClass.php'], []);
    }
}
