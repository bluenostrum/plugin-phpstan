<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\ForbiddenSuffixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ForbiddenSuffixRule> */
final class ForbiddenSuffixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new ForbiddenSuffixRule(['Suffix'], 'test.suffix');
    }

    public function testForbiddenSuffix(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/BadSuffix.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\BuildingBlock\\BadSuffix' must not end with 'Suffix' suffix.",
                7,
            ],
        ]);
    }

    public function testValidClass(): void
    {
        $this->analyse([__DIR__ . '/../data/BuildingBlock/SuffixedClass.php'], []);
    }

    public function testInterfaceIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/EmptyInterface.php'], []);
    }

    public function testTraitIgnored(): void
    {
        $this->analyse([__DIR__ . '/../data/TestTrait.php'], []);
    }

    public function testNoForbiddenSuffixFound(): void
    {
        $this->analyse([__DIR__ . '/../data/ValidFinalClass.php'], []);
    }
}
