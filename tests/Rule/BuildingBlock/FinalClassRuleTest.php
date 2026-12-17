<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\FinalClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<FinalClassRule> */
#[CoversClass(FinalClassRule::class)]
final class FinalClassRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new FinalClassRule('test.final');
    }

    #[TestDox('Abstract class ignored')]
    public function testAbstractClassIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/AbstractClass.php'], []);
    }

    #[TestDox('Interface ignored')]
    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('A non-final class is reported')]
    public function testNonFinalClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/NonFinalNonReadonlyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\NonFinalNonReadonlyClass'"
                    . ' must be final.',
                7,
            ],
        ]);
    }

    #[TestDox('Trait ignored')]
    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('A final class passes')]
    public function testValidFinalClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ValidFinalClass.php'], []);
    }
}
