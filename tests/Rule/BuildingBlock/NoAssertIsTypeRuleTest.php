<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\NamespacePatternMatcher;
use Bluenostrum\PhpStan\Rule\BuildingBlock\NoAssertIsTypeRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoAssertIsTypeRule> */
#[CoversClass(NoAssertIsTypeRule::class)]
#[CoversClass(NamespacePatternMatcher::class)]
final class NoAssertIsTypeRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    #[Override]
    protected function getRule(): Rule
    {
        return new NoAssertIsTypeRule(
            patterns: ['/Repository$/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\ExcludedRepository$/']
                : [],
        );
    }

    #[TestDox('Exclude pattern skips matching class')]
    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse(
            [__DIR__ . '/../Fixture/Assert/ExcludedIsTypeRepositoryFixture.php'],
            [],
        );
    }

    #[TestDox('assert(is_*()) on a mixed value is reported')]
    public function testRule(): void
    {
        $message = 'Use Webmozart Assert:: (e.g. Assert::numeric/string/integer)'
            . ' instead of assert(is_*()) on mixed-typed values'
            . ' — assert() may be disabled in production.';

        $this->analyse(
            [__DIR__ . '/../Fixture/Assert/NoAssertIsTypeFixture.php'],
            [
                [$message, 22],
                [$message, 54],
            ],
        );
    }
}
