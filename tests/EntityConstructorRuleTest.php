<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Tests\Rule;

use bluenostrum\PhpStan\Rule\EntityConstructorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<EntityConstructorRule> */
final class EntityConstructorRuleTest extends RuleTestCase
{
    private bool $withExcludePatterns = false;

    protected function getRule(): Rule
    {
        return new EntityConstructorRule(
            patterns: ['/^bluenostrum\\\\PhpStan\\\\Tests\\\\Rule\\\\Data\\\\/'],
            excludePatterns: $this->withExcludePatterns
                ? ['/\\\\Excluded\\\\/']
                : [],
        );
    }

    public function testForbidsFinalEntityWithPublicConstructor(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/FinalEntityPublicConstructor.php'], [
            [
                'Final entity bluenostrum\PhpStan\Tests\Rule\Data\Configurable\FinalEntityPublicConstructor must have private constructor',
                7,
            ],
        ]);
    }

    public function testForbidsFinalEntityMissingCreateMethod(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/FinalEntityMissingCreate.php'], [
            [
                'Final entity bluenostrum\PhpStan\Tests\Rule\Data\Configurable\FinalEntityMissingCreate must have public static create() method',
                7,
            ],
        ]);
    }

    public function testForbidsAbstractEntityWithPublicConstructor(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/AbstractEntityPublicConstructor.php'], [
            [
                'Abstract entity bluenostrum\PhpStan\Tests\Rule\Data\Configurable\AbstractEntityPublicConstructor must have protected constructor',
                7,
            ],
        ]);
    }

    public function testAllowsFinalEntityWithPrivateConstructorAndCreate(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/FinalEntityValidConstructor.php'], []);
    }

    public function testAllowsAbstractEntityWithProtectedConstructor(): void
    {
        $this->analyse([__DIR__ . '/../data/Configurable/AbstractEntityValidConstructor.php'], []);
    }

    public function testIgnoresClassesOutsidePatterns(): void
    {
        $this->analyse([__DIR__ . '/../data/AbstractClass.php'], []);
    }

    public function testExcludePatternSkipsMatchingClass(): void
    {
        $this->withExcludePatterns = true;

        $this->analyse([__DIR__ . '/../data/Excluded/ExcludedEntityUsage.php'], []);
    }
}
