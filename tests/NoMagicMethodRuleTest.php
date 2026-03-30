<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoMagicMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoMagicMethodRule> */
final class NoMagicMethodRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new NoMagicMethodRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsMagicMethods(): void
    {
        $this->analyse([__DIR__ . '/../data/MagicMethodClass.php'], [
            [
                'Magic method __get() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\MagicMethodClass. Avoid magic methods to preserve type safety.',
                7,
            ],
            [
                'Magic method __set() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\MagicMethodClass. Avoid magic methods to preserve type safety.',
                7,
            ],
            [
                'Magic method __call() is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\MagicMethodClass. Avoid magic methods to preserve type safety.',
                7,
            ],
        ]);
    }

    public function testAllowsNonForbiddenMagicMethods(): void
    {
        $this->analyse([__DIR__ . '/../data/NoMagicMethodClass.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedMagicMethodClass.php'], []);
    }
}
