<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\BuildingBlock;

use Bluenostrum\PhpStan\Rule\BuildingBlock\CompositeRule;
use Bluenostrum\PhpStan\Rule\BuildingBlock\FinalClassRule;
use Bluenostrum\PhpStan\Rule\BuildingBlock\ReadonlyClassRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<CompositeRule> */
#[CoversClass(CompositeRule::class)]
final class CompositeRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new CompositeRule([
            new FinalClassRule('test.final'),
            new ReadonlyClassRule('test.readonly'),
        ]);
    }

    #[TestDox('Combines multiple rule errors')]
    public function testCombinesMultipleRuleErrors(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/NonFinalNonReadonlyClass.php'], [
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\NonFinalNonReadonlyClass'"
                    . ' must be final.',
                7,
            ],
            [
                "Class 'Bluenostrum\\PhpStan\\Tests\\Rule\\Fixture\\BuildingBlock\\NonFinalNonReadonlyClass'"
                    . ' must be readonly.',
                7,
            ],
        ]);
    }

    #[TestDox('A class satisfying every combined rule passes')]
    public function testValidClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/BuildingBlock/CompositeTestValidClass.php'], []);
    }
}
