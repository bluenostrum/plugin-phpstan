<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Table;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function strtolower;

/**
 * Forbids the mapping forms that declare an index outside #[Index] and #[UniqueConstraint].
 *
 * `#[Column(unique: true)]` makes the schema tool add a unique index named
 * `UNIQ_<hash>`. A named #[UniqueConstraint] on the same column replaces that
 * index, which makes the flag redundant at best and a hash at worst.
 * `#[Table(indexes: ...)]` and `#[Table(uniqueConstraints: ...)]` are
 * deprecated since ORM 3 in favour of the class-level attributes, and neither
 * RequiredIndexNameRule nor RequiredForeignKeyIndexRule looks inside them.
 * Declaring every index as its own class-level attribute keeps the index rules
 * authoritative.
 *
 * `unique` is read as the named argument or the sixth positional one and
 * flagged when it resolves to `true`. `indexes` and `uniqueConstraints` are
 * read as the named arguments or the third and fourth positional ones and
 * flagged when present and not `null`. Attribute names are compared
 * case-insensitively on their resolved class name, so aliased imports match.
 * The comparison is on names, not reflection, so the rule works without
 * Doctrine ORM installed.
 *
 * @implements Rule<Attribute>
 */
final readonly class NoImplicitIndexRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.implicitIndex';

    private const int UNIQUE_POSITION = 5;

    /** Table parameter => its position. */
    private const array TABLE_INDEX_PARAMETERS = [
        'indexes' => 2,
        'uniqueConstraints' => 3,
    ];

    private AttributeReader $attributeReader;

    public function __construct()
    {
        $this->attributeReader = new AttributeReader();
    }

    #[Override]
    public function getNodeType(): string
    {
        return Attribute::class;
    }

    /**
     * @param Attribute $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return match (strtolower($scope->resolveName($node->name))) {
            strtolower(Column::class) => $this->checkColumn($node, $scope),
            strtolower(Table::class) => $this->checkTable($node, $scope),
            default => [],
        };
    }

    /** @return list<IdentifierRuleError> */
    private function checkColumn(Attribute $attribute, Scope $scope): array
    {
        $unique = $this->attributeReader->named($attribute->args, 'unique')
            ?? $this->attributeReader->positional($attribute->args, self::UNIQUE_POSITION);

        if (! $unique instanceof Arg || ! $scope->getType($unique->value)->isTrue()->yes()) {
            return [];
        }

        return [
            $this->error($attribute, sprintf(
                '#[%s] must not set unique: true; declare a named #[UniqueConstraint] on the column instead.'
                . ' Doctrine otherwise adds a UNIQ_<hash> index that changes with the table or columns.',
                $attribute->name->getLast(),
            )),
        ];
    }

    /** @return list<IdentifierRuleError> */
    private function checkTable(Attribute $attribute, Scope $scope): array
    {
        $errors = [];

        foreach (self::TABLE_INDEX_PARAMETERS as $parameter => $position) {
            $argument = $this->attributeReader->named($attribute->args, $parameter)
                ?? $this->attributeReader->positional($attribute->args, $position);

            if (! $argument instanceof Arg || $scope->getType($argument->value)->isNull()->yes()) {
                continue;
            }

            $errors[] = $this->error($attribute, sprintf(
                '#[%s] must not declare %s; declare #[Index] and #[UniqueConstraint] on the class instead,'
                . ' where the index name rules can see them.',
                $attribute->name->getLast(),
                $parameter,
            ));
        }

        return $errors;
    }

    private function error(Attribute $attribute, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier(self::IDENTIFIER)
            ->line($attribute->getStartLine())
            ->build();
    }
}
