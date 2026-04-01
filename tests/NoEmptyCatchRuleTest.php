<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoEmptyCatchRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoEmptyCatchRule> */
final class NoEmptyCatchRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoEmptyCatchRule();
    }

    public function testForbidsEmptyCatch(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/EmptyCatchClass.php'], [
            [
                'Empty catch block is not allowed. Handle the exception, log it, or re-throw.',
                15,
            ],
        ]);
    }

    public function testAllowsNonEmptyCatch(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NonEmptyCatchClass.php'], []);
    }
}
