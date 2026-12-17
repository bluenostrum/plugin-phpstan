<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\FinalClassRule;
use Bluenostrum\PhpStan\Rule\BuildingBlock\InterfaceConstraintRule;
use Bluenostrum\PhpStan\Rule\Naming\NoInterfaceSuffixRule;
use Bluenostrum\PhpStan\Tests\Rule\Fixture\TestInterface;
use Override;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<InterfaceConstraintRule> */
#[CoversClass(InterfaceConstraintRule::class)]
final class InterfaceConstraintRuleTest extends RuleTestCase
{
    /** @var Rule<InClassNode>|null */
    private Rule|null $innerRule = null;

    #[Override]
    protected function getRule(): Rule
    {
        return new InterfaceConstraintRule(
            $this->innerRule ?? new FinalClassRule('test.final'),
            TestInterface::class,
        );
    }

    #[TestDox('Applies rule to class implementing interface')]
    public function testAppliesRuleToClassImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/NonFinalTestInterfaceImpl.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\NonFinalTestInterfaceImpl'"
                    . ' must be final.',
                9,
            ],
        ]);
    }

    #[TestDox('Ignores class not implementing interface')]
    public function testIgnoresClassNotImplementingInterface(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/NonFinalClass.php'], []);
    }

    #[TestDox('Ignores interface')]
    public function testIgnoresInterface(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestInterface.php'], []);
    }

    #[TestDox('Ignores an interface extending the required interface, even for an inner rule that checks interfaces')]
    public function testIgnoresInterfaceExtendingRequiredInterface(): void
    {
        $this->innerRule = new NoInterfaceSuffixRule();

        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/ExtendedTestInterface.php'], []);
    }

    #[TestDox('Ignores trait')]
    public function testIgnoresTrait(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/TestTrait.php'], []);
    }
}
