<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\DeclareStrictTypesRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<DeclareStrictTypesRule> */
#[CoversClass(DeclareStrictTypesRule::class)]
final class DeclareStrictTypesRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new DeclareStrictTypesRule();
    }

    #[TestDox('Allows file with strict types')]
    public function testAllowsFileWithStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/NoErrorSuppressionClass.php'], []);
    }

    #[TestDox('Forbids missing strict types')]
    public function testForbidsMissingStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/DeclareStrictTypes/MissingStrictTypes.php'], [
            [
                'File is missing declare(strict_types=1).',
                3,
            ],
        ]);
    }
}
