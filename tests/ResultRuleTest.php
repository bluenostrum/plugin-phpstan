<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ResultRule;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ResultRule> */
final class ResultRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ResultRule();
    }

    public function testConstructor(): void
    {
        $resultRule = new ResultRule();
        self::assertInstanceOf(ResultRule::class, $resultRule);
    }

    public function testGetNodeType(): void
    {
        $resultRule = new ResultRule();
        self::assertSame(InClassNode::class, $resultRule->getNodeType());
    }

    public function testIgnoresNonResultClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testReportsNonFinalResult(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalResult.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalResult' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalResult' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\NonFinalResult' must not end with 'Result' suffix.",
                9,
            ],
        ]);
    }
}
