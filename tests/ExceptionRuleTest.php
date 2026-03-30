<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ExceptionRule;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ExceptionRule> */
final class ExceptionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ExceptionRule();
    }

    public function testConstructor(): void
    {
        $exceptionRule = new ExceptionRule();
        self::assertInstanceOf(ExceptionRule::class, $exceptionRule);
    }

    public function testGetNodeType(): void
    {
        $exceptionRule = new ExceptionRule();
        self::assertSame(InClassNode::class, $exceptionRule->getNodeType());
    }

    public function testIgnoresNonExceptionClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalException(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalException.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalException' must be final.",
                10,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalException' must not end with 'Exception' suffix.",
                10,
            ],
        ]);
    }
}
