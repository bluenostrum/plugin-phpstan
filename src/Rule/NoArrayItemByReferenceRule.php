<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ArrayItem> */
final readonly class NoArrayItemByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return ArrayItem::class;
    }

    /**
     * @param ArrayItem $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->byRef) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Array item by reference (&) is not allowed.',
            )->identifier('bluenostrum.arrayItemByReference.forbidden')->build(),
        ];
    }
}
