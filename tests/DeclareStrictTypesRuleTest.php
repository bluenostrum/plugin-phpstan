<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\DeclareStrictTypesRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<DeclareStrictTypesRule> */
final class DeclareStrictTypesRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new DeclareStrictTypesRule();
    }

    public function testForbidsMissingStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/DeclareStrictTypes/MissingStrictTypes.php'], [
            [
                'File is missing declare(strict_types=1).',
                3,
            ],
        ]);
    }

    public function testAllowsFileWithStrictTypes(): void
    {
        $this->analyse([__DIR__ . '/../data/NoErrorSuppressionClass.php'], []);
    }
}
