<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoDebugStatementRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoDebugStatementRule> */
#[CoversClass(NoDebugStatementRule::class)]
final class NoDebugStatementRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoDebugStatementRule();
    }

    #[TestDox('Allows non-debug calls')]
    public function testAllowsNonDebugCalls(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/NoDebugStatementClass.php'], []);
    }

    #[TestDox('Forbids debug statements')]
    public function testForbidsDebugStatements(): void
    {
        $this->analyse([__DIR__ . '/../data/ForbiddenFunction/DebugStatementClass.php'], [
            [
                'Call to var_dump() is not allowed. Remove debug statements before committing.',
                11,
            ],
            [
                'Call to print_r() is not allowed. Remove debug statements before committing.',
                16,
            ],
        ]);
    }
}
