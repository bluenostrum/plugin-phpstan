<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule;

use Bluenostrum\PhpStan\Rule\FinalClassRule;
use Bluenostrum\PhpStan\Rule\InterfaceConstraintRule;
use Bluenostrum\PhpStan\Tests\Rule\Data\TestInterface;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<InterfaceConstraintRule> */
#[CoversClass(InterfaceConstraintRule::class)]
final class InterfaceConstraintRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        $finalClassRule = new FinalClassRule('test.final');

        return new InterfaceConstraintRule($finalClassRule, TestInterface::class);
    }

    #[TestDox('Applies rule to class implementing interface')]
    public function testAppliesRuleToClassImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/NonFinalTestInterfaceImpl.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\NonFinalTestInterfaceImpl' must be final.",
                9,
            ],
        ]);
    }

    #[TestDox('Ignores class not implementing interface')]
    public function testIgnoresClassNotImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/NonFinalClass.php'], []);
    }

    #[TestDox('Ignores interface')]
    public function testIgnoresInterface(): void
    {
        $this->analyse([__DIR__ . '/../data/TestInterface.php'], []);
    }

    #[TestDox('Ignores trait')]
    public function testIgnoresTrait(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }
}
