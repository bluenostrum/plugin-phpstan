<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\ReadonlyClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ReadonlyClassRule> */
final class ReadonlyClassRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ReadonlyClassRule('test.readonly');
    }

    public function testNonReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NonFinalNonReadonlyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\NonFinalNonReadonlyClass' must be readonly.",
                7,
            ],
        ]);
    }

    public function testValidReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/ReadonlyTestValidClass.php'], []);
    }

    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
