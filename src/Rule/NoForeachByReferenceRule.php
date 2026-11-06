<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Foreach_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Foreach_> */
final readonly class NoForeachByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Foreach_::class;
    }

    /**
     * @param Foreach_ $node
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
                'foreach by reference (&) is not allowed.',
            )->identifier('bluenostrum.foreachByReference.forbidden')->build(),
        ];
    }
}
