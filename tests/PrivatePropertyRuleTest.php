<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\PrivatePropertyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<PrivatePropertyRule> */
final class PrivatePropertyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new PrivatePropertyRule('test.private');
    }

    public function testPublicProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/PublicPropertyClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\PublicPropertyClass' property '\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\PublicPropertyClass' property '\$protectedProp' is protected but must be private.",
                7,
            ],
        ]);
    }

    public function testMixedVisibilityReportsAllNonPrivateProperties(): void
    {
        $this->analyse([__DIR__ . '/../data/MixedVisibilityClass.php'], [
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\MixedVisibilityClass' property '\$publicProp' is public but must be private.",
                7,
            ],
            [
                "Class 'bluenostrum\\PhpStan\\Tests\\Rule\\Data\\MixedVisibilityClass' property '\$protectedProp' is protected but must be private.",
                7,
            ],
        ]);
    }

    public function testValidPrivateClass(): void
    {
        $this->analyse([__DIR__ . '/../data/PrivateOnlyClass.php'], []);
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
