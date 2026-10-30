<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\RequiredDollarEndOnlyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<RequiredDollarEndOnlyRule> */
#[CoversClass(RequiredDollarEndOnlyRule::class)]
final class RequiredDollarEndOnlyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new RequiredDollarEndOnlyRule();
    }

    private function message(string $pattern): string
    {
        return sprintf(
            'Regex "%s" ends in $ without the D modifier, so it also matches before a trailing newline.'
            . ' Add the D modifier or anchor with \z.',
            $pattern,
        );
    }

    #[TestDox('End-only literal and multiline patterns pass')]
    public function testEndOnlyLiteralAndMultilinePatternsPass(): void
    {
        $this->analyse([__DIR__ . '/../data/Regex/DollarWithEndOnly.php'], []);
    }

    #[TestDox('Patterns ending in dollar without end-only are flagged')]
    public function testPatternsEndingInDollarWithoutEndOnlyAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../data/Regex/DollarWithoutEndOnly.php'], [
            [$this->message('/^[a-z]+$/'), 11],
            [$this->message('#^[a-z-]+$#i'), 13],
            [$this->message('/^\d+$/'), 17],
            [$this->message('{^\w+$}'), 18],
            [$this->message('/^(foo|bar)$/'), 19],
            [$this->message('/^\d+$/u'), 20],
            [$this->message('/^a\\\\$/'), 21],
            [$this->message('/^\d*$/'), 22],
            [$this->message('/^\d+$/'), 24],
            [$this->message('/^\d+ $/x'), 25],
            [$this->message('/^\d+$/'), 26],
        ]);
    }
}
