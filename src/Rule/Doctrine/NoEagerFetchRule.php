<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Doctrine;

use Doctrine\ORM\Mapping\ManyToMany;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\OneToMany;
use Doctrine\ORM\Mapping\OneToOne;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;

use function array_any;
use function sprintf;
use function strtolower;
use function strtoupper;

/**
 * Forbids `fetch: 'EAGER'` on a Doctrine ORM association.
 *
 * An eager association is loaded with every read of its owner, whether the
 * caller wants it or not, and the loads chain through the associations of the
 * associated entities. It cannot be turned off for one query, so it turns
 * every query on the owner into a join or an extra select. Leave the
 * association lazy and fetch-join it in the query that needs it.
 *
 * `fetch` is read as the named argument or at its position in each
 * association attribute, and flagged when it can be the constant string
 * `EAGER` (case-insensitive); a value PHPStan cannot resolve is accepted.
 *
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports (`#[ORM\ManyToOne]`) are matched. The comparison is
 * on names, not reflection, so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<Attribute>
 */
final readonly class NoEagerFetchRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.eagerFetch';

    /** Association attribute => the position of its `fetch` parameter. */
    private const array FETCH_POSITIONS = [
        ManyToMany::class => 4,
        ManyToOne::class => 2,
        OneToMany::class => 3,
        OneToOne::class => 4,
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

    private function isEager(Arg $fetch, Scope $scope): bool
    {
        return array_any(
            $scope->getType($fetch->value)->getConstantStrings(),
            static fn (ConstantStringType $string): bool => strtoupper($string->getValue()) === 'EAGER',
        );
    }

    /**
     * @param Attribute $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $resolvedName = strtolower($scope->resolveName($node->name));

        foreach (self::FETCH_POSITIONS as $attributeClass => $position) {
            if (strtolower($attributeClass) !== $resolvedName) {
                continue;
            }

            $fetch = $this->attributeReader->argument($node->args, 'fetch', $position);

            if (! $fetch instanceof Arg || ! $this->isEager($fetch, $scope)) {
                return [];
            }

            return [
                RuleErrorBuilder::message(sprintf(
                    "#[%s] must not set fetch: 'EAGER'; leave the association lazy"
                    . ' and fetch-join it in the query that needs it.',
                    $node->name->getLast(),
                ))->identifier(self::IDENTIFIER)->build(),
            ];
        }

        return [];
    }
}
