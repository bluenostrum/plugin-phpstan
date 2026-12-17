<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoDieRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoDieRule> */
#[CoversClass(NoDieRule::class)]
final class NoDieRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoDieRule();
    }

    #[TestDox('Allows exceptions')]
    public function testAllowsExceptions(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/NoDieClass.php'], []);
    }

    #[TestDox('die and exit are reported')]
    public function testForbidsDieAndExit(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/DieClass.php'], [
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
}
