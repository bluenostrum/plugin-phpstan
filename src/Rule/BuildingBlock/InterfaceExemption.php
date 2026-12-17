<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;

use function array_any;

/**
 * Decides whether the code being analysed sits in a class implementing one of
 * the given interfaces.
 *
 * The rules using it leave such classes alone, so no project has to maintain
 * an ignore entry for them: a clock implementation has to read the system
 * clock, which is what the rules forbid everywhere else. The class is matched
 * by name through PHPStan's `ObjectType`, so an interface inherited through a
 * parent class or another interface counts, and one that is not installed
 * matches nothing. Code outside a class is never exempt.
 */
final readonly class InterfaceExemption
{
    /** @param list<non-empty-string> $interfaces */
    public function __construct(
        private array $interfaces,
    ) {
    }

    public function exempts(Scope $scope): bool
    {
        $classReflection = $scope->getClassReflection();

        if (! $classReflection instanceof ClassReflection) {
            return false;
        }

        $class = new ObjectType($classReflection->getName());

        return array_any(
            $this->interfaces,
            static fn (string $interface): bool => new ObjectType($interface)->isSuperTypeOf($class)->yes(),
        );
    }
}
