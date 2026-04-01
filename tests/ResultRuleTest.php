<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ResultRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ResultRule> */
final class ResultRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ResultRule();
    }

    public function testIgnoresNonResultClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalResult(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/NonFinalResult.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalResult' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalResult' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalResult' must not end with 'Result' suffix.",
                9,
            ],
        ]);
    }

    public function testReportsForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/BadSuffixResult.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\BadSuffixResult' must not end with 'Result' suffix.",
                9,
            ],
        ]);
    }
}
