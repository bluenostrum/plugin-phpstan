<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\JoinTable;
use Doctrine\ORM\Mapping\ManyToMany;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function strtolower;

/**
 * Requires every Doctrine ORM join table to carry an explicit name.
 *
 * An owning #[ManyToMany] without a #[JoinTable], or with one that names no
 * table, gets a table called `<owner>_<target>` from the two table names. That
 * name shifts whenever either table is renamed (so schema diffs drop and
 * recreate the join table, and its rows with it), and it cannot be read from
 * the mapping. The name is the `name:` named argument or the first positional
 * one of #[JoinTable], and must resolve to constant strings none of which is
 * blank; a value PHPStan cannot resolve is accepted.
 *
 * A #[ManyToMany] with `mappedBy` is the inverse side, owns no table and is
 * ignored. `mappedBy` is recognised as the named argument or as the second
 * positional one. The foreign keys of a join table are named by
 * RequiredForeignKeyNameRule.
 *
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports (`#[ORM\JoinTable]`) are matched. The comparison is
 * on names, not reflection, so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class RequiredJoinTableNameRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.joinTableName';

    private const string REASON = 'Doctrine otherwise derives the join table name from the two table names,'
        . ' which a rename of either changes silently.';

    private const int MAPPED_BY_POSITION = 1;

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
        $attributes = $this->attributeReader->byClass($node->getAttrGroups(), $scope);

        $property = '$' . $node->getName();

        $joinTable = $attributes[strtolower(JoinTable::class)][0] ?? null;

        if ($joinTable instanceof Attribute) {
            $name = $this->attributeReader->argument($joinTable->args, 'name', 0);

            if ($name instanceof Arg && $this->nonBlankName->isSatisfiedBy($scope->getType($name->value))) {
                return [];
            }

            return [
                $this->error($joinTable, sprintf('#[JoinTable] on %s must declare a non-empty name;', $property)),
            ];
        }

        foreach ($attributes[strtolower(ManyToMany::class)] ?? [] as $association) {
            $isInverse = $this->attributeReader->hasValue(
                $association->args,
                'mappedBy',
                self::MAPPED_BY_POSITION,
                $scope,
            );

            if ($isInverse) {
                continue;
            }

            return [
                $this->error($association, sprintf(
                    '#[ManyToMany] on %s owns the association and must declare a #[JoinTable] with a non-empty name;',
                    $property,
                )),
            ];
        }

        return [];
    }
}
