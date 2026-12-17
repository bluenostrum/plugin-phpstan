<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Doctrine;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;

use function strtolower;

/**
 * Reads attributes and their arguments for the Doctrine mapping rules.
 *
 * Attribute names are resolved through the scope and lowercased, so aliased
 * imports (`#[ORM\JoinColumn]`) and miscased references match their class.
 * Named arguments are matched exactly, as PHP does; a positional argument is
 * looked up by its index among the attribute's arguments, which is its
 * parameter position since named arguments cannot precede positional ones.
 */
final readonly class AttributeReader
{
    /**
     * The argument given by name or at its parameter position.
     *
     * PHP rejects an argument given both ways, so at most one matches.
     *
     * @param array<Arg> $args
     */
    public function argument(array $args, string $name, int $position): Arg|null
    {
        foreach ($args as $index => $arg) {
            $matches = $arg->name instanceof Identifier
                ? $arg->name->toString() === $name
                : $index === $position;

            if ($matches) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * The value of a reflected attribute argument given by name or at its parameter position.
     *
     * @param array<int|string, mixed> $arguments as reflection returns them: positional by index, named by name
     */
    public function argumentValue(array $arguments, string $name, int $position): mixed
    {
        foreach ([$name, $position] as $key) {
            $value = $arguments[$key] ?? null;

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param array<AttributeGroup> $attributeGroups
     *
     * @return array<string, non-empty-list<Attribute>> attributes keyed by lowercased resolved class name
     */
    public function byClass(array $attributeGroups, Scope $scope): array
    {
        $attributes = [];

        foreach ($attributeGroups as $attributeGroup) {
            foreach ($attributeGroup->attrs as $attribute) {
                $attributes[strtolower($scope->resolveName($attribute->name))][] = $attribute;
            }
        }

        return $attributes;
    }

    /**
     * Whether the argument given by name or at its parameter position is not `null`.
     *
     * @param array<Arg> $args
     */
    public function hasValue(array $args, string $name, int $position, Scope $scope): bool
    {
        $argument = $this->argument($args, $name, $position);

        return $argument instanceof Arg && ! $scope->getType($argument->value)->isNull()->yes();
    }

    /** @param array<Node> $args */
    public function named(array $args, string $name): Arg|null
    {
        foreach ($args as $arg) {
            if ($arg instanceof Arg && $arg->name instanceof Identifier && $arg->name->toString() === $name) {
                return $arg;
            }
        }

        return null;
    }
}
