<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\OneToOne;
use Doctrine\ORM\Mapping\UniqueConstraint;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\BetterReflection\NodeCompiler\Exception\UnableToCompileNode;
use PHPStan\BetterReflection\Reflection\Adapter\FakeReflectionAttribute;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionAttribute;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionClass;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_filter;
use function array_values;
use function count;
use function is_array;
use function is_string;
use function sprintf;
use function str_replace;
use function strtolower;

/**
 * Forbids an owning #[OneToOne] whose single join column no declared #[UniqueConstraint] spans.
 *
 * Doctrine marks that join column unique whatever the mapping says, and the
 * schema tool backs it with a unique index it names `UNIQ_<hash>` itself. The
 * only way to name it is a #[UniqueConstraint] on the class spanning exactly
 * that column: the schema tool drops the implicit index that a declared
 * constraint fulfils before adding the declared one, and a constraint over more
 * columns fulfils nothing. Mapping the association as #[ManyToOne] under the
 * same named constraint yields the same schema, for a model that needs no
 * inverse one-to-one.
 *
 * A #[OneToOne] with `mappedBy` is inverse and owns no column. One on an #[Id]
 * property, or spanning several #[JoinColumn], is not flagged: Doctrine names
 * those constraints after the field instead of hashing them. Single-table
 * inheritance is not detected, so an owning one-to-one there is flagged too,
 * although Doctrine adds no index for it.
 *
 * The spanning constraint is looked up on the class declaring the property
 * and on its parents, as Doctrine copies the constraints of a mapped
 * superclass into each entity. It spans the column when its `columns` is that
 * single name, compared ignoring case, quotes and underscores, or when its
 * `fields` is the property alone. A join column without `name` defaults to
 * `<property>_id`, as Doctrine's default naming strategy does; a `name` PHPStan
 * cannot resolve to one string matches no `columns`. Constraint arguments are
 * read through reflection, so constants resolve; a constraint whose arguments
 * cannot be evaluated statically is ignored.
 *
 * `mappedBy` is read as the named argument or the second positional one, the
 * join column `name` as the named argument or the first positional one, and
 * `columns` and `fields` as named arguments or at their ORM 3 position.
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports match.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class NoOwningOneToOneRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.owningOneToOne';

    private const int MAPPED_BY_POSITION = 1;

    private const int JOIN_COLUMN_NAME_POSITION = 0;

    private const int COLUMNS_POSITION = 1;

    private const int FIELDS_POSITION = 2;

    private AttributeReader $attributeReader;

    public function __construct()
    {
        $this->attributeReader = new AttributeReader();
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    private function hasMappedBy(Attribute $attribute, Scope $scope): bool
    {
        $mappedBy = $this->attributeReader->named($attribute->args, 'mappedBy')
            ?? $this->attributeReader->positional($attribute->args, self::MAPPED_BY_POSITION);

        return $mappedBy instanceof Arg && ! $scope->getType($mappedBy->value)->isNull()->yes();
    }

    private function isSpannedByDeclaredConstraint(
        ClassReflection $classReflection,
        string $property,
        string|null $column,
    ): bool {
        foreach ([$classReflection, ...$classReflection->getParents()] as $class) {
            $nativeClass = $class->getNativeReflection();

            if (! $nativeClass instanceof ReflectionClass) {
                continue;
            }

            foreach ($nativeClass->getAttributes() as $attribute) {
                if (strtolower($attribute->getName()) !== strtolower(UniqueConstraint::class)) {
                    continue;
                }

                if ($this->spans($attribute, $property, $column)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return string|null the local column, null when its name does not resolve to one string */
    private function joinColumnName(
        ClassPropertyNode $classPropertyNode,
        Attribute|null $joinColumn,
        Scope $scope,
    ): string|null {
        $name = $joinColumn instanceof Attribute
            ? $this->attributeReader->named($joinColumn->args, 'name')
                ?? $this->attributeReader->positional($joinColumn->args, self::JOIN_COLUMN_NAME_POSITION)
            : null;

        if (! $name instanceof Arg) {
            return $classPropertyNode->getName() . '_id';
        }

        $strings = $scope->getType($name->value)->getConstantStrings();

        return count($strings) === 1 ? $strings[0]->getValue() : null;
    }

    private function normalise(string $column): string
    {
        return strtolower(str_replace(['`', '"', '_'], '', $column));
    }

    /**
     * @param ClassPropertyNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes  = $this->attributeReader->byClass($node->getAttrGroups(), $scope);
        $joinColumns = $attributes[strtolower(JoinColumn::class)] ?? [];

        if (($attributes[strtolower(Id::class)] ?? null) !== null || count($joinColumns) > 1) {
            return [];
        }

        $owningOneToOnes = array_values(array_filter(
            $attributes[strtolower(OneToOne::class)] ?? [],
            fn (Attribute $attribute): bool => ! $this->hasMappedBy($attribute, $scope),
        ));

        if ($owningOneToOnes === []) {
            return [];
        }

        $column = $this->joinColumnName($node, $joinColumns[0] ?? null, $scope);

        if ($this->isSpannedByDeclaredConstraint($node->getClassReflection(), $node->getName(), $column)) {
            return [];
        }

        $errors = [];

        foreach ($owningOneToOnes as $owningOneToOne) {
            $errors[] = RuleErrorBuilder::message(sprintf(
                '#[%s] on $%s owns a single join column that no declared #[UniqueConstraint] spans,'
                . ' so Doctrine backs it with a UNIQ_<hash> index it names itself;'
                . ' declare a named #[UniqueConstraint] on %s alone, or map it as #[ManyToOne] under one.',
                $owningOneToOne->name->getLast(),
                $node->getName(),
                $column === null ? 'the join column' : sprintf("'%s'", $column),
            ))
                ->identifier(self::IDENTIFIER)
                ->line($owningOneToOne->getStartLine())
                ->build();
        }

        return $errors;
    }

    /** Whether the constraint spans exactly the join column, as DBAL requires to drop the implicit index. */
    private function spans(
        ReflectionAttribute|FakeReflectionAttribute $uniqueConstraint,
        string $property,
        string|null $column,
    ): bool {
        try {
            $arguments = $uniqueConstraint->getArguments();
        } catch (UnableToCompileNode) {
            return false;
        }

        if ($this->stringList($arguments['fields'] ?? $arguments[self::FIELDS_POSITION] ?? null) === [$property]) {
            return true;
        }

        $columns = $this->stringList($arguments['columns'] ?? $arguments[self::COLUMNS_POSITION] ?? null);

        return $column !== null && count($columns) === 1 && $this->normalise($columns[0]) === $this->normalise($column);
    }

    /** @return list<string> the strings of a list argument; anything else reads as an empty list */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $strings = [];

        foreach ($value as $item) {
            if (! is_string($item)) {
                return [];
            }

            $strings[] = $item;
        }

        return $strings;
    }
}
