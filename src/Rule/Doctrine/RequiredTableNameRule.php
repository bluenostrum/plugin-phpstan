<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Doctrine;

use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Table;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function strtolower;

/**
 * Requires every Doctrine ORM #[Entity] to name its table.
 *
 * Without `#[Table(name: ...)]` the schema tool derives the table from the
 * class name, so renaming or moving the class silently renames the table (the
 * schema diff drops and recreates it), and the name cannot be read from the
 * mapping. The name is the `name:` named argument or the first positional one,
 * and must resolve to constant strings none of which is blank; a value PHPStan
 * cannot resolve is accepted.
 *
 * An entity extending another #[Entity] is skipped: under single-table
 * inheritance it shares its parent's table and declares none. A
 * #[MappedSuperclass] maps no table and is not checked either.
 *
 * Attribute names are compared case-insensitively on their resolved class name,
 * so aliased imports (`#[ORM\Table]`) are matched. The comparison is on names,
 * not reflection, so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<InClassNode>
 */
final readonly class RequiredTableNameRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.tableName';

    private const string REASON = 'Doctrine otherwise derives the table name from the class name,'
        . ' which a rename or a move changes silently.';

    private AttributeReader $attributeReader;

    private NonBlankName $nonBlankName;

    public function __construct()
    {
        $this->attributeReader = new AttributeReader();

        $this->nonBlankName = new NonBlankName();
    }

    private function error(Attribute $attribute, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message . ' ' . self::REASON)
            ->identifier(self::IDENTIFIER)
            ->line($attribute->getStartLine())
            ->build();
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    private function hasEntityParent(InClassNode $node): bool
    {
        foreach ($node->getClassReflection()->getParents() as $parent) {
            foreach ($parent->getNativeReflection()->getAttributes() as $attribute) {
                if (strtolower($attribute->getName()) === strtolower(Entity::class)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param InClassNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes = $this->attributeReader->byClass($node->getOriginalNode()->attrGroups, $scope);

        $entity = $attributes[strtolower(Entity::class)][0] ?? null;

        if (! $entity instanceof Attribute || $this->hasEntityParent($node)) {
            return [];
        }

        $table = $attributes[strtolower(Table::class)][0] ?? null;

        if (! $table instanceof Attribute) {
            return [$this->error($entity, '#[Entity] must be paired with a #[Table] declaring a non-empty name;')];
        }

        $name = $this->attributeReader->argument($table->args, 'name', 0);

        if ($name instanceof Arg && $this->nonBlankName->isSatisfiedBy($scope->getType($name->value))) {
            return [];
        }

        return [$this->error($table, '#[Table] must declare a non-empty name;')];
    }
}
