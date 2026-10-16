<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;

use function strtolower;

/**
 * Reads attributes and their arguments off the AST for the Doctrine mapping rules.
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

    /** @param list<Arg> $args */
    public function positional(array $args, int $position): Arg|null
    {
        $arg = $args[$position] ?? null;

        return $arg instanceof Arg && ! $arg->name instanceof Identifier ? $arg : null;
    }
}
