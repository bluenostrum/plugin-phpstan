<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoSqlConcatenationRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

use function sprintf;

/** @extends RuleTestCase<NoSqlConcatenationRule> */
#[CoversClass(NoSqlConcatenationRule::class)]
final class NoSqlConcatenationRuleTest extends RuleTestCase
{
    private function built(string $method): string
    {
        return sprintf(
            'The statement given to %s() is built by concatenation, interpolation or sprintf().'
            . ' Keep it constant and bind the values as parameters instead.',
            $method,
        );
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new NoSqlConcatenationRule();
    }

    #[TestDox('Bound, constant and unfollowed statements, and other receivers and methods, pass')]
    public function testBoundStatementsPass(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Sql/BoundStatements.php'], []);
    }

    #[TestDox('A concatenated, interpolated or formatted statement is reported under the method as written')]
    public function testBuiltStatementsAreReported(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Sql/BuiltStatements.php'], [
            [$this->built('executeQuery'), 23],
            [$this->built('createQuery'), 28],
            [$this->built('query'), 33],
            [$this->built('where'), 38],
            [$this->built('FETCHONE'), 43],
        ]);
    }
}
