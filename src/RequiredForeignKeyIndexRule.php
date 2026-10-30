<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Index;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToOne;
use Doctrine\ORM\Mapping\UniqueConstraint;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\BetterReflection\NodeCompiler\Exception\UnableToCompileNode;
use PHPStan\BetterReflection\Reflection\Adapter\FakeReflectionAttribute;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionAttribute;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionClass;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionProperty;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_any;
use function array_map;
use function array_slice;
use function array_unshift;
use function count;
use function explode;
use function implode;
use function is_array;
use function is_string;
use function sprintf;
use function str_replace;
use function strtolower;

/**
 * Requires the join column of every owning association to lead a declared index.
 *
 * When the schema tool adds a foreign key, DBAL also adds an index on its
 * local columns unless an index of the table already starts with them. That
 * implicit index is named `IDX_<hash>` from the table and columns, with the
 * usual drawbacks: the name shifts whenever either changes, cannot be
 * referenced from code and reads as noise in the database.
 *
 * For every owning #[ManyToOne] or #[OneToOne] of an #[Entity], the rule looks
 * for an #[Index] or #[UniqueConstraint] declared on the class or one of its
 * parents whose `columns` begin with the association's join columns, in
 * order, or whose `fields` begin with the property. The primary key counts
 * too: an association that is the first #[Id] of the entity leads it.
 * `#[JoinColumn(unique: true)]` is flagged on its own, since Doctrine turns it
 * into a `UNIQ_<hash>` index whatever else is declared.
 *
 * A join column without `name` defaults to `<property>_id`, as Doctrine's
 * default naming strategy does. Column names are compared ignoring case,
 * quotes and underscores, so the underscore naming strategy's spelling matches
 * as well.
 *
 * Properties inherited from a mapped superclass are checked on each entity,
 * where their columns live, and reported on the class. Properties inherited
 * from another entity are checked on that entity only. Doctrine honours only
 * the root entity's indexes under single-table inheritance; declare them there.
 *
 * Join tables are out of scope: the mapping offers no way to declare an index
 * on them, so the `IDX_` hash on their inverse side cannot be avoided through
 * attributes.
 *
 * Attributes are read through reflection, so constants resolve. `columns`,
 * `fields` and the #[OneToOne] `mappedBy` are accepted as named arguments or at
 * their ORM 3 position; #[ManyToOne] has no `mappedBy` and always owns its join
 * columns. `name` and `unique` of #[JoinColumn] as named arguments or, for
 * `name`, as the first positional one. An attribute whose arguments cannot be
 * evaluated statically is ignored.
 *
 * @implements Rule<InClassNode>
 */
final readonly class RequiredForeignKeyIndexRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.foreignKeyIndex';

    private const string REASON = 'Doctrine otherwise adds an IDX_<hash> index on the join column'
        . ' that changes with the table or columns.';

    private AttributeReader $attributeReader;

    public function __construct()
    {
        $this->attributeReader = new AttributeReader();
    }

    /** @return array<int|string, mixed>|null null when an argument cannot be evaluated statically */
    private function arguments(ReflectionAttribute|FakeReflectionAttribute $attribute): array|null
    {
        try {
            return $attribute->getArguments();
        } catch (UnableToCompileNode) {
            return null;
        }
    }

    /** @return list<ReflectionAttribute|FakeReflectionAttribute> */
    private function attributes(ReflectionClass|ReflectionProperty $reflection, string $attributeClass): array
    {
        $wanted     = strtolower($attributeClass);
        $attributes = [];

        foreach ($reflection->getAttributes() as $attribute) {
            if (strtolower($attribute->getName()) !== $wanted) {
                continue;
            }

            $attributes[] = $attribute;
        }

        return $attributes;
    }

    /**
     * @param array{columns: list<string>, fields: list<string>} $index
     * @param non-empty-list<string>                             $columns
     */
    private function covers(array $index, array $columns, string $property): bool
    {
        if (($index['fields'][0] ?? null) === $property) {
            return true;
        }

        return array_slice($index['columns'], 0, count($columns)) === array_map($this->normalise(...), $columns);
    }

    /**
     * @param list<ReflectionClass> $lineage root ancestor first, the class itself last
     *
     * @return list<array{columns: list<string>, fields: list<string>}> normalised column and field prefixes
     */
    private function declaredIndexes(array $lineage): array
    {
        $indexes = [];

        foreach ($lineage as $nativeClass) {
            foreach ([Index::class, UniqueConstraint::class] as $attributeClass) {
                foreach ($this->attributes($nativeClass, $attributeClass) as $attribute) {
                    $arguments = $this->arguments($attribute);

                    if ($arguments === null) {
                        continue;
                    }

                    $indexes[] = [
                        'columns' => array_map(
                            $this->normalise(...),
                            $this->stringList($this->attributeReader->argumentValue($arguments, 'columns', 1)),
                        ),
                        'fields' => $this->stringList($this->attributeReader->argumentValue($arguments, 'fields', 2)),
                    ];
                }
            }
        }

        return $indexes;
    }

    private function describe(ReflectionProperty $reflectionProperty, ReflectionClass $reflectionClass): string
    {
        $declaringClass = $reflectionProperty->getDeclaringClass();

        if ($declaringClass->getName() === $reflectionClass->getName()) {
            return '$' . $reflectionProperty->getName();
        }

        return sprintf('$%s (inherited from %s)', $reflectionProperty->getName(), $declaringClass->getName());
    }

    private function error(
        ReflectionProperty $reflectionProperty,
        ReflectionClass $reflectionClass,
        string $message,
    ): IdentifierRuleError {
        $ruleErrorBuilder = RuleErrorBuilder::message($message)->identifier(self::IDENTIFIER);

        if ($reflectionProperty->getDeclaringClass()->getName() === $reflectionClass->getName()) {
            $ruleErrorBuilder->line($reflectionProperty->getBetterReflection()->getStartLine());
        }

        return $ruleErrorBuilder->build();
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    private function hasAttribute(ReflectionClass $reflectionClass, string $attributeClass): bool
    {
        return $this->attributes($reflectionClass, $attributeClass) !== [];
    }

    /**
     * An entity checks its own properties and those inherited from a mapped
     * superclass; properties inherited from another entity are that entity's.
     */
    private function isCheckedOn(ReflectionProperty $reflectionProperty, ReflectionClass $reflectionClass): bool
    {
        $declaringClass = $reflectionProperty->getDeclaringClass();

        return $declaringClass->getName() === $reflectionClass->getName()
            || ! $this->hasAttribute($declaringClass, Entity::class);
    }

    private function isUnique(ReflectionAttribute|FakeReflectionAttribute $joinColumn): bool
    {
        return ($this->arguments($joinColumn)['unique'] ?? false) === true;
    }

    /**
     * @param list<ReflectionAttribute|FakeReflectionAttribute> $joinColumns
     *
     * @return non-empty-list<string>|null the local columns in declaration order, null when one cannot be read
     */
    private function joinColumnNames(ReflectionProperty $reflectionProperty, array $joinColumns): array|null
    {
        if ($joinColumns === []) {
            return [$reflectionProperty->getName() . '_id'];
        }

        $columns = [];

        foreach ($joinColumns as $joinColumn) {
            $arguments = $this->arguments($joinColumn);

            if ($arguments === null) {
                return null;
            }

            $name = $this->attributeReader->argumentValue($arguments, 'name', 0)
                ?? $reflectionProperty->getName() . '_id';

            if (! is_string($name)) {
                return null;
            }

            $columns[] = $name;
        }

        return $columns;
    }

    /** @return list<ReflectionClass> root ancestor first, the class itself last */
    private function lineage(ClassReflection $classReflection, ReflectionClass $reflectionClass): array
    {
        $lineage = [$reflectionClass];

        foreach ($classReflection->getParents() as $parent) {
            $nativeParent = $parent->getNativeReflection();

            if (! $nativeParent instanceof ReflectionClass) {
                continue;
            }

            array_unshift($lineage, $nativeParent);
        }

        return $lineage;
    }

    private function normalise(string $column): string
    {
        return strtolower(str_replace(['`', '"', '_'], '', $column));
    }

    private function owningAssociation(
        ReflectionProperty $reflectionProperty,
    ): ReflectionAttribute|FakeReflectionAttribute|null {
        foreach ([ManyToOne::class, OneToOne::class] as $associationClass) {
            foreach ($this->attributes($reflectionProperty, $associationClass) as $association) {
                $arguments = $this->arguments($association);

                if (
                    $arguments !== null
                    && (
                        $associationClass === ManyToOne::class
                        || $this->attributeReader->argumentValue($arguments, 'mappedBy', 1) === null
                    )
                ) {
                    return $association;
                }
            }
        }

        return null;
    }

    /**
     * The first identifier property of the entity, in mapping order (ancestors
     * first), leads the primary key; the primary key then covers its columns.
     *
     * @param list<ReflectionClass> $lineage
     */
    private function primaryKeyLeader(array $lineage): string|null
    {
        foreach ($lineage as $nativeClass) {
            foreach ($nativeClass->getProperties() as $property) {
                if ($this->attributes($property, Id::class) !== []) {
                    return $property->getName();
                }
            }
        }

        return null;
    }

    /**
     * @param InClassNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $nativeClass     = $classReflection->getNativeReflection();

        if (! $nativeClass instanceof ReflectionClass || ! $this->hasAttribute($nativeClass, Entity::class)) {
            return [];
        }

        $lineage          = $this->lineage($classReflection, $nativeClass);
        $declaredIndexes  = $this->declaredIndexes($lineage);
        $primaryKeyLeader = $this->primaryKeyLeader($lineage);
        $errors           = [];

        foreach ($nativeClass->getProperties() as $reflectionProperty) {
            if (! $this->isCheckedOn($reflectionProperty, $nativeClass)) {
                continue;
            }

            $error = $this->propertyError($reflectionProperty, $nativeClass, $declaredIndexes, $primaryKeyLeader);

            if (! $error instanceof IdentifierRuleError) {
                continue;
            }

            $errors[] = $error;
        }

        return $errors;
    }

    /** @param list<array{columns: list<string>, fields: list<string>}> $declaredIndexes */
    private function propertyError(
        ReflectionProperty $reflectionProperty,
        ReflectionClass $reflectionClass,
        array $declaredIndexes,
        string|null $primaryKeyLeader,
    ): IdentifierRuleError|null {
        $association = $this->owningAssociation($reflectionProperty);

        if ($association === null) {
            return null;
        }

        $joinColumns = $this->attributes($reflectionProperty, JoinColumn::class);

        if (array_any($joinColumns, $this->isUnique(...))) {
            return $this->error($reflectionProperty, $reflectionClass, sprintf(
                '#[JoinColumn] on %s must not set unique: true;'
                . ' declare a named #[UniqueConstraint] on the column instead.'
                . ' Doctrine otherwise adds a UNIQ_<hash> index that changes with the table or columns.',
                $this->describe($reflectionProperty, $reflectionClass),
            ));
        }

        $columns = $this->joinColumnNames($reflectionProperty, $joinColumns);

        if ($columns === null || $reflectionProperty->getName() === $primaryKeyLeader) {
            return null;
        }

        $isCovered = array_any(
            $declaredIndexes,
            fn (array $index): bool => $this->covers($index, $columns, $reflectionProperty->getName()),
        );

        if ($isCovered) {
            return null;
        }

        return $this->error($reflectionProperty, $reflectionClass, sprintf(
            '#[%s] on %s needs a declared index: add an #[Index] or #[UniqueConstraint]'
            . ' to the entity whose columns start with %s. %s',
            $this->shortName($association),
            $this->describe($reflectionProperty, $reflectionClass),
            implode(', ', array_map(static fn (string $column): string => sprintf("'%s'", $column), $columns)),
            self::REASON,
        ));
    }

    private function shortName(ReflectionAttribute|FakeReflectionAttribute $attribute): string
    {
        $segments = explode('\\', $attribute->getName());

        return $segments[count($segments) - 1];
    }

    /** @return list<string> the strings of a list argument; anything else reads as an empty list */
    private function stringList(mixed $value): array
    {
        $strings = [];

        foreach (is_array($value) ? $value : [] as $item) {
            if (! is_string($item)) {
                return [];
            }

            $strings[] = $item;
        }

        return $strings;
    }
}
