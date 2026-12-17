<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Type;

use Bluenostrum\PhpStan\Rule\Type\RequiredDollarEndOnlyRule;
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

    #[TestDox('Grouped pattern constants, each string of an argument, and patterns with outer whitespace are flagged')]
    public function testEdgeCasesThatAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Regex/DollarEdgeCases.php'], [
            [$this->message('/^a$/'), 10],
            [$this->message('/^b$/'), 11],
            [$this->message('/^\d+$/'), 15],
            [$this->message('/^a$/'), 16],
            [$this->message('/^b$/'), 16],
            [$this->message(' /^\d+$/'), 17],
            [$this->message('/^name$/'), 18],
            [$this->message('/^\d+$ /x'), 19],
            [$this->message('/\d+$/'), 20],
        ]);
    }

    #[TestDox(
        'Dynamic class calls, unterminated patterns, a dollar before trailing space, an escaped dollar,'
        . " another class's regex(), a blank pattern and a spread argument pass",
    )]
    public function testEdgeCasesThatPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Regex/DollarEdgeCasesPassing.php'], []);
    }

    #[TestDox('End-only literal and multiline patterns pass')]
    public function testEndOnlyLiteralAndMultilinePatternsPass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Regex/DollarWithEndOnly.php'], []);
    }

    #[TestDox('Patterns ending in dollar without end-only are flagged')]
    public function testPatternsEndingInDollarWithoutEndOnlyAreFlagged(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Regex/DollarWithoutEndOnly.php'], [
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
