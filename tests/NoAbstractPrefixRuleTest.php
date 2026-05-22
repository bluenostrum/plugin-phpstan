<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\NoAbstractPrefixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<NoAbstractPrefixRule> */
final class NoAbstractPrefixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAbstractPrefixRule();
    }

    public function testForbidsAbstractPrefix(): void
    {
        $this->analyse([__DIR__ . '/../data/Naming/AbstractPrefixedClass.php'], [
            [
                "Abstract class 'Bluenostrum\PhpStan\Tests\Rule\Data\Naming\AbstractPrefixedClass' must not use the 'Abstract' prefix. The abstract keyword is sufficient.",
                7,
            ],
        ]);
    }

    public function testAllowsAbstractClassWithoutPrefix(): void
    {
        $this->analyse([__DIR__ . '/../data/Naming/ValidAbstractClass.php'], []);
    }
}
