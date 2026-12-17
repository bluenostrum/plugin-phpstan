<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoPrintRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoPrintRule> */
#[CoversClass(NoPrintRule::class)]
final class NoPrintRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoPrintRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('print is reported')]
    public function testForbidsPrint(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/PrintClass.php'], [
            [
                'Use of print is not allowed.',
                11,
            ],
        ]);
    }
}
