<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\NoAnonymousClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoAnonymousClassRule> */
final class NoAnonymousClassRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAnonymousClassRule();
    }

    public function testForbidsAnonymousClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/AnonymousClass/AnonymousClassUsage.php'], [
            [
                'Anonymous classes are not allowed. Use a named class instead.',
                13,
            ],
        ]);
    }

    public function testAllowsNamedClasses(): void
    {
        $this->analyse([__DIR__ . '/../data/AnonymousClass/NamedClassUsage.php'], []);
    }
}
