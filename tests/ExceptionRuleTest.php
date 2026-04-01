<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ExceptionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ExceptionRule> */
final class ExceptionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ExceptionRule();
    }

    public function testIgnoresNonExceptionClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalException(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/NonFinalException.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalException' must be final.",
                10,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalException' must not end with 'Exception' suffix.",
                10,
            ],
        ]);
    }

    public function testReportsForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/BadSuffixException.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\BadSuffixException' must not end with 'Exception' suffix.",
                10,
            ],
        ]);
    }
}
