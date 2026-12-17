<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoEmptyCatchRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoEmptyCatchRule> */
#[CoversClass(NoEmptyCatchRule::class)]
final class NoEmptyCatchRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEmptyCatchRule();
    }

    #[TestDox('Allows non-empty catch')]
    public function testAllowsNonEmptyCatch(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/NonEmptyCatchClass.php'], []);
    }

    #[TestDox('Forbids empty catch')]
    public function testForbidsEmptyCatch(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/EmptyCatchClass.php'], [
            [
                'Empty catch block is not allowed. Handle the exception, log it, or re-throw.',
                15,
            ],
        ]);
    }
}
