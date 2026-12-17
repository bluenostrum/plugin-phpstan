<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\ReadonlyClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<ReadonlyClassRule> */
#[CoversClass(ReadonlyClassRule::class)]
final class ReadonlyClassRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ReadonlyClassRule('test.readonly');
    }

    #[TestDox('Enum ignored, since PHP forbids a readonly enum')]
    public function testEnumIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/TestEnum.php'], []);
    }

    #[TestDox('Interface ignored')]
    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/EmptyInterface.php'], []);
    }

    #[TestDox('A non-readonly class is reported')]
    public function testNonReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/NonFinalNonReadonlyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\NonFinalNonReadonlyClass'"
                    . ' must be readonly.',
                7,
            ],
        ]);
    }

    #[TestDox('Trait ignored')]
    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }

    #[TestDox('A readonly class passes')]
    public function testValidReadonlyClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/ReadonlyTestValidClass.php'], []);
    }
}
