<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoEchoRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoEchoRule> */
#[CoversClass(NoEchoRule::class)]
final class NoEchoRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoEchoRule();
    }

    #[TestDox('Allows normal code')]
    public function testAllowsNormalCode(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/MatchClass.php'], []);
    }

    #[TestDox('echo is reported')]
    public function testForbidsEcho(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/EchoClass.php'], [
            [
                'Use of echo is not allowed.',
                11,
            ],
        ]);
    }
}
