<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoAnonymousClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoAnonymousClassRule> */
#[CoversClass(NoAnonymousClassRule::class)]
final class NoAnonymousClassRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAnonymousClassRule();
    }

    #[TestDox('Allows named classes')]
    public function testAllowsNamedClasses(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/AnonymousClass/NamedClassUsage.php'], []);
    }

    #[TestDox('Forbids anonymous classes')]
    public function testForbidsAnonymousClasses(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/AnonymousClass/AnonymousClassUsage.php'], [
            [
                'Anonymous classes are not allowed. Use a named class instead.',
                13,
            ],
        ]);
    }
}
