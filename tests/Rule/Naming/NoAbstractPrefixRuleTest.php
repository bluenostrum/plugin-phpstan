<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Naming;

use Bluenostrum\PhpStan\Rule\Naming\NoAbstractPrefixRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;

/** @extends RuleTestCase<NoAbstractPrefixRule> */
#[CoversClass(NoAbstractPrefixRule::class)]
final class NoAbstractPrefixRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new NoAbstractPrefixRule();
    }

    #[TestDox('Allows abstract class without prefix')]
    public function testAllowsAbstractClassWithoutPrefix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/ValidAbstractClass.php'], []);
    }

    #[TestDox('Allows the prefix on a concrete class')]
    public function testAllowsPrefixOnConcreteClass(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/AbstractPrefixedConcreteClass.php'], []);
    }

    #[TestDox('Allows the prefix on an interface declaring methods')]
    public function testAllowsPrefixOnInterface(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/AbstractPrefixedInterface.php'], []);
    }

    #[TestDox('Forbids abstract prefix')]
    public function testForbidsAbstractPrefix(): void
    {
        $this->analyse([__DIR__ . '/../Fixture/Naming/AbstractPrefixedClass.php'], [
            [
                "Abstract class 'Bluenostrum\PhpStan\Tests\Rule\Fixture\Naming\AbstractPrefixedClass' must not use the "
                    . "'Abstract' prefix. The abstract keyword is sufficient.",
                7,
            ],
        ]);
    }
}
