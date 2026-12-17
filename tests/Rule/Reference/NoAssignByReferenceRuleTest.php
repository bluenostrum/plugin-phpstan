<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Reference;

use Bluenostrum\PhpStan\Rule\Reference\NoAssignByReferenceRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoAssignByReferenceRule> */
#[CoversClass(NoAssignByReferenceRule::class)]
final class NoAssignByReferenceRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAssignByReferenceRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('Assignment by reference is reported, plain assignment is not')]
    public function testForbidsAssignByReference(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/AssignByReferenceClass.php'], [
            [
                'Assignment by reference (=&) is not allowed.',
                14,
            ],
        ]);
    }
}
