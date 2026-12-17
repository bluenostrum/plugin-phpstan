<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Construct;

use Bluenostrum\PhpStan\Rule\Construct\NoMagicMethodRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoMagicMethodRule> */
#[CoversClass(NoMagicMethodRule::class)]
final class NoMagicMethodRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoMagicMethodRule();
    }

    #[TestDox('Allows non-forbidden magic methods')]
    public function testAllowsNonForbiddenMagicMethods(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/NoMagicMethodClass.php'], []);
    }

    #[TestDox('Forbids a magic method declared after a regular method')]
    public function testForbidsMagicMethodAfterRegularMethod(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/MagicMethodAfterRegularMethodClass.php'], [
            [
                'Magic method __get() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodAfterRegularMethodClass. '
                    . 'Avoid magic methods to preserve type safety.',
                7,
            ],
        ]);
    }

    #[TestDox('Forbids magic methods')]
    public function testForbidsMagicMethods(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/MagicMethodClass.php'], [
            [
                'Magic method __get() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodClass. Avoid magic methods '
                    . 'to preserve type safety.',
                7,
            ],
            [
                'Magic method __set() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodClass. Avoid magic methods '
                    . 'to preserve type safety.',
                7,
            ],
            [
                'Magic method __call() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodClass. Avoid magic methods '
                    . 'to preserve type safety.',
                7,
            ],
            [
                'Magic method __sleep() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodClass. Avoid magic methods '
                    . 'to preserve type safety.',
                7,
            ],
            [
                'Magic method __wakeup() is not allowed in '
                    . 'Bluenostrum\PhpStan\Tests\Rule\Fixture\ForbiddenFunction\MagicMethodClass. Avoid magic methods '
                    . 'to preserve type safety.',
                7,
            ],
        ]);
    }

    #[TestDox('Ignores interfaces')]
    public function testIgnoresInterfaces(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/ForbiddenFunction/MagicMethodInterface.php'], []);
    }
}
