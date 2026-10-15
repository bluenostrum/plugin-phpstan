<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\ORM\Mapping\Index;
use Doctrine\ORM\Mapping\UniqueConstraint;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

use function array_all;
use function array_any;
use function sprintf;
use function strtolower;
use function trim;

/**
 * Requires Doctrine ORM #[Index] and #[UniqueConstraint] to carry an explicit name.
 *
 * Without one, Doctrine derives `IDX_<hash>` / `UNIQ_<hash>` from the table and
 * column names. That name shifts whenever the table or the column list changes
 * (so schema diffs drop and recreate the index), cannot be referenced from code
 * when handling a constraint violation, and reads as noise in the database.
 *
 * The name is accepted as the `name:` named argument or as a positional string
 * argument: `name` is the first parameter in ORM 3 and, for #[Index], the third
 * in ORM 2; in both attributes it is the only string parameter. The value must
 * resolve to constant strings none of which is blank. A value PHPStan cannot
 * resolve is accepted.
 *
 * Attribute names are compared case-insensitively on their resolved class name,
 * so aliased imports (`#[ORM\Index]`) are matched. The comparison is on names,
 * not reflection, so the rule works without Doctrine ORM installed.
 *
 * @implements Rule<Attribute>
 */
final readonly class RequiredIndexNameRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.indexName';

    private const array ATTRIBUTES = [Index::class, UniqueConstraint::class];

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
        $resolvedName = strtolower($scope->resolveName($node->name));

        $isIndexAttribute = array_any(
            self::ATTRIBUTES,
            static fn (string $attribute): bool => strtolower($attribute) === $resolvedName,
        );

        if (! $isIndexAttribute) {
            return [];
        }

        $name = $this->findNameArgument($node, $scope);

        if ($name instanceof Arg && $this->isNonBlankName($scope->getType($name->value))) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                '#[%s] must declare a non-empty name;'
                . ' Doctrine otherwise autogenerates a hash-based one that changes with the table or columns.',
                $node->name->getLast(),
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }

    private function findNameArgument(Attribute $attribute, Scope $scope): Arg|null
    {
        foreach ($attribute->args as $arg) {
            if ($arg->name instanceof Identifier) {
                if ($arg->name->toLowerString() === 'name') {
                    return $arg;
                }

                continue;
            }

            if ($scope->getType($arg->value)->isString()->yes()) {
                return $arg;
            }
        }

        return null;
    }

    private function isNonBlankName(Type $type): bool
    {
        if ($type->isNull()->yes()) {
            return false;
        }

        $constantStrings = $type->getConstantStrings();

        if ($constantStrings === []) {
            // Not resolvable to a literal: give the benefit of the doubt.
            return true;
        }

        return array_all(
            $constantStrings,
            static fn (ConstantStringType $constantStringType): bool => trim($constantStringType->getValue()) !== '',
        );
    }
}
