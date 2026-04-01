<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\HandlerRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<HandlerRule> */
final class HandlerRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new HandlerRule();
    }

    public function testValidCreateUser(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/ValidCreateUser.php'], []);
    }

    public function testIgnoresNonHandlerClass(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    public function testNonFinalHandler(): void
    {
        $this->analyse([__DIR__ . '/../data/Composed/NonFinalHandler.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalHandler' must be final.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalHandler' must be readonly.",
                9,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\Composed\\NonFinalHandler' must not end with 'Handler' suffix.",
                9,
            ],
        ]);
    }
}
