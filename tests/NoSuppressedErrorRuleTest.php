<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoSuppressedErrorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoSuppressedErrorRule> */
final class NoSuppressedErrorRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new NoSuppressedErrorRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsSuppressedErrors(): void
    {
        $this->analyse([__DIR__ . '/../data/SuppressedErrorClass.php'], [
            [
                'Suppressing PHPStan errors with @phpstan-ignore is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\SuppressedErrorClass.',
                9,
            ],
            [
                'Suppressing Psalm errors with @psalm-suppress is not allowed in bluenostrum\PhpStan\Tests\Rule\Data\SuppressedErrorClass.',
                12,
            ],
        ]);
    }

    public function testAllowsClassWithoutSuppression(): void
    {
        $this->analyse([__DIR__ . '/../data/NoSuppressedErrorClass.php'], []);
    }

    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedSuppressedErrorClass.php'], []);
    }
}
