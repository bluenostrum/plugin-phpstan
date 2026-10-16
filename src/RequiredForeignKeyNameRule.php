<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\JoinTable;
use Doctrine\ORM\Mapping\ManyToMany;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToOne;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_any;
use function sprintf;
use function strtolower;

/**
 * Requires every Doctrine ORM association that owns a foreign key to name it.
 *
 * The schema tool derives `FK_<hash>` from the table and the local columns
 * when no name is given. That name shifts whenever either changes (so schema
 * diffs drop and recreate the constraint), cannot be referenced from code when
 * handling a constraint violation, and reads as noise in the database.
 *
 * A foreign key on the entity's own table comes from the join columns of an
 * owning #[ManyToOne] or #[OneToOne]: one of the property's #[JoinColumn]
 * attributes must carry a non-empty `foreignKeyName`, and an owning association
 * without any #[JoinColumn] is flagged since Doctrine would default one. The
 * two foreign keys of a #[JoinTable] must be named through `foreignKeyName` and
 * `inverseForeignKeyName`, either on the table attribute or on one of the
 * nested `new JoinColumn(...)` of the matching side; an owning #[ManyToMany]
 * without a #[JoinTable] is flagged for the same reason. A side with
 * `mappedBy` is inverse, owns no foreign key and is ignored.
 *
 * Names are read from named arguments only: `foreignKeyName` sits far down the
 * parameter lists, so a positional spelling is not a realistic form. The value
 * must resolve to constant strings none of which is blank; a value PHPStan
 * cannot resolve is accepted. `mappedBy` is recognised as the named argument or
 * as the second positional one, where both association attributes declare it.
 *
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports (`#[ORM\JoinColumn]`) are matched. The comparison is
 * on names, not reflection, so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class RequiredForeignKeyNameRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.foreignKeyName';

    private const string REASON = 'Doctrine otherwise autogenerates a hash-based FK_ name'
        . ' that changes with the table or columns.';

    private const int MAPPED_BY_POSITION = 1;

    /** Join-table name parameter => the join-columns parameter whose nested columns may carry it instead. */
    private const array JOIN_TABLE_SIDES = [
        'foreignKeyName' => 'joinColumns',
        'inverseForeignKeyName' => 'inverseJoinColumns',
    ];

    private NonBlankName $nonBlankName;

    private NodeFinder $nodeFinder;

    public function __construct()
    {
        $this->nonBlankName = new NonBlankName();
        $this->nodeFinder   = new NodeFinder();
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    /**
     * @param ClassPropertyNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes = $this->attributesByClass($node, $scope);
        $property   = '$' . $node->getName();

        return [
            ...$this->checkJoinColumns($attributes, $property, $scope),
            ...$this->checkJoinTable($attributes, $property, $scope),
        ];
    }

    /** @return array<string, non-empty-list<Attribute>> attributes keyed by lowercased resolved class name */
    private function attributesByClass(ClassPropertyNode $classPropertyNode, Scope $scope): array
    {
        $attributes = [];

        foreach ($classPropertyNode->getAttrGroups() as $attributeGroup) {
            foreach ($attributeGroup->attrs as $attribute) {
                $attributes[strtolower($scope->resolveName($attribute->name))][] = $attribute;
            }
        }

        return $attributes;
    }

    /**
     * @param array<string, non-empty-list<Attribute>> $attributes
     *
     * @return list<IdentifierRuleError>
     */
    private function checkJoinColumns(array $attributes, string $property, Scope $scope): array
    {
        $joinColumns = $attributes[strtolower(JoinColumn::class)] ?? [];

        if ($joinColumns !== []) {
            $isNamed = array_any(
                $joinColumns,
                fn (Attribute $attribute): bool => $this->hasNonBlankName($attribute->args, 'foreignKeyName', $scope),
            );

            if ($isNamed) {
                return [];
            }

            return [
                $this->error(
                    $joinColumns[0],
                    sprintf(
                        '#[%s] on %s must declare a non-empty foreignKeyName on one of its join columns;',
                        $joinColumns[0]->name->getLast(),
                        $property,
                    ),
                ),
            ];
        }

        $owner = $this->owningAssociation($attributes, [ManyToOne::class, OneToOne::class], $scope);

        if (! $owner instanceof Attribute) {
            return [];
        }

        return [
            $this->error(
                $owner,
                sprintf(
                    '#[%s] on %s must declare a #[JoinColumn] with a non-empty foreignKeyName;',
                    $owner->name->getLast(),
                    $property,
                ),
            ),
        ];
    }

    /**
     * @param array<string, non-empty-list<Attribute>> $attributes
     *
     * @return list<IdentifierRuleError>
     */
    private function checkJoinTable(array $attributes, string $property, Scope $scope): array
    {
        $joinTables = $attributes[strtolower(JoinTable::class)] ?? [];

        if ($joinTables !== []) {
            $joinTable = $joinTables[0];
            $errors    = [];

            foreach (self::JOIN_TABLE_SIDES as $name => $columns) {
                if ($this->isJoinTableSideNamed($joinTable, $name, $columns, $scope)) {
                    continue;
                }

                $errors[] = $this->error(
                    $joinTable,
                    sprintf(
                        '#[%s] on %s must declare a non-empty %s, on the attribute or on one of its %s;',
                        $joinTable->name->getLast(),
                        $property,
                        $name,
                        $columns,
                    ),
                );
            }

            return $errors;
        }

        $owner = $this->owningAssociation($attributes, [ManyToMany::class], $scope);

        if (! $owner instanceof Attribute) {
            return [];
        }

        return [
            $this->error(
                $owner,
                sprintf(
                    '#[%s] on %s owns the association and must declare a #[JoinTable]'
                    . ' with a non-empty foreignKeyName and inverseForeignKeyName;',
                    $owner->name->getLast(),
                    $property,
                ),
            ),
        ];
    }

    private function isJoinTableSideNamed(Attribute $attribute, string $name, string $columns, Scope $scope): bool
    {
        if ($this->hasNonBlankName($attribute->args, $name, $scope)) {
            return true;
        }

        $joinColumns = $this->findNamedArgument($attribute->args, $columns);

        if (! $joinColumns instanceof Arg) {
            return false;
        }

        // A single `new JoinColumn(...)` or an array of them.
        return array_any(
            $this->nodeFinder->findInstanceOf($joinColumns->value, New_::class),
            fn (New_ $new): bool => $this->hasNonBlankName($new->args, 'foreignKeyName', $scope),
        );
    }

    /**
     * @param array<string, non-empty-list<Attribute>> $attributes
     * @param list<class-string>                       $associationClasses
     */
    private function owningAssociation(array $attributes, array $associationClasses, Scope $scope): Attribute|null
    {
        foreach ($associationClasses as $associationClass) {
            foreach ($attributes[strtolower($associationClass)] ?? [] as $association) {
                if (! $this->hasMappedBy($association, $scope)) {
                    return $association;
                }
            }
        }

        return null;
    }

    private function hasMappedBy(Attribute $attribute, Scope $scope): bool
    {
        $mappedBy = $this->findNamedArgument($attribute->args, 'mappedBy')
            ?? $this->findPositionalArgument($attribute->args, self::MAPPED_BY_POSITION);

        return $mappedBy instanceof Arg && ! $scope->getType($mappedBy->value)->isNull()->yes();
    }

    /** @param array<Node> $args */
    private function hasNonBlankName(array $args, string $name, Scope $scope): bool
    {
        $argument = $this->findNamedArgument($args, $name);

        return $argument instanceof Arg && $this->nonBlankName->isSatisfiedBy($scope->getType($argument->value));
    }

    /** @param array<Node> $args */
    private function findNamedArgument(array $args, string $name): Arg|null
    {
        foreach ($args as $arg) {
            if ($arg instanceof Arg && $arg->name instanceof Identifier && $arg->name->toString() === $name) {
                return $arg;
            }
        }

        return null;
    }

    /** @param list<Arg> $args */
    private function findPositionalArgument(array $args, int $position): Arg|null
    {
        $arg = $args[$position] ?? null;

        return $arg instanceof Arg && ! $arg->name instanceof Identifier ? $arg : null;
    }

    private function error(Attribute $attribute, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message . ' ' . self::REASON)
            ->identifier(self::IDENTIFIER)
            ->line($attribute->getStartLine())
            ->build();
    }
}
