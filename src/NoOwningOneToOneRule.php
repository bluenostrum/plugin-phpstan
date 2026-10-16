<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\OneToOne;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function count;
use function sprintf;
use function strtolower;

/**
 * Forbids an owning #[OneToOne] with a single join column.
 *
 * Doctrine marks that join column unique whatever the mapping says, and the
 * schema tool backs it with a unique index it names `UNIQ_<hash>` itself, next
 * to any constraint the class declares. No attribute removes it. Mapping the
 * association as #[ManyToOne] with a named #[UniqueConstraint] on the column
 * yields the same schema under a chosen name, and the foreign key rules then
 * cover it.
 *
 * A #[OneToOne] with `mappedBy` is inverse and owns no column. One on an #[Id]
 * property, or spanning several #[JoinColumn], is not flagged: Doctrine names
 * those constraints after the field instead of hashing them. Single-table
 * inheritance is not detected, so an owning one-to-one there is flagged too,
 * although Doctrine adds no index for it.
 *
 * `mappedBy` is read as the named argument or the second positional one.
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports match. The comparison is on names, not reflection,
 * so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class NoOwningOneToOneRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.owningOneToOne';

    private const int MAPPED_BY_POSITION = 1;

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

    /**
     * @param ClassPropertyNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes = $this->attributeReader->byClass($node->getAttrGroups(), $scope);

        if (isset($attributes[strtolower(Id::class)]) || count($attributes[strtolower(JoinColumn::class)] ?? []) > 1) {
            return [];
        }

        $errors = [];

        foreach ($attributes[strtolower(OneToOne::class)] ?? [] as $oneToOne) {
            if ($this->hasMappedBy($oneToOne, $scope)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                '#[%s] on $%s owns a single join column, which Doctrine backs with a UNIQ_<hash> index it names itself;'
                . ' map it as #[ManyToOne] with a named #[UniqueConstraint] on the column instead.',
                $oneToOne->name->getLast(),
                $node->getName(),
            ))
                ->identifier(self::IDENTIFIER)
                ->line($oneToOne->getStartLine())
                ->build();
        }

        return $errors;
    }

    private function hasMappedBy(Attribute $attribute, Scope $scope): bool
    {
        $mappedBy = $this->attributeReader->named($attribute->args, 'mappedBy')
            ?? $this->attributeReader->positional($attribute->args, self::MAPPED_BY_POSITION);

        return $mappedBy instanceof Arg && ! $scope->getType($mappedBy->value)->isNull()->yes();
    }
}
