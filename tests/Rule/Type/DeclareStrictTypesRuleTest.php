<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Type;

use Bluenostrum\PhpStan\Rule\Type\DeclareStrictTypesRule;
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

    #[TestDox('Allows an empty file, which holds no statement to report on')]
    public function testAllowsEmptyFile(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DeclareStrictTypes/EmptyFile.php'], []);
    }

    #[TestDox('Allows file with strict types')]
    public function testAllowsFileWithStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/NoErrorSuppressionClass.php'], []);
    }

    #[TestDox('Allows strict types declared after a shebang line')]
    public function testAllowsStrictTypesAfterShebang(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DeclareStrictTypes/ShebangStrictTypes.php'], []);
    }

    #[TestDox('Forbids missing strict types')]
    public function testForbidsMissingStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DeclareStrictTypes/MissingStrictTypes.php'], [
            [
                'File is missing declare(strict_types=1).',
                3,
            ],
        ]);
    }

    #[TestDox('Forbids a file whose only declare sets another directive to 1')]
    public function testForbidsOtherDirectiveSetToOne(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/DeclareStrictTypes/OtherDeclareOnly.php'], [
            [
                'File is missing declare(strict_types=1).',
                3,
            ],
        ]);
    }
}
