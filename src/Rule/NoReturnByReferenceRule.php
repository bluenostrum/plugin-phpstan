<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\FunctionLike;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FunctionLike> */
final readonly class NoReturnByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return FunctionLike::class;
    }

    /**
     * @param FunctionLike $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->returnsByRef()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Returning by reference (&) is not allowed.',
            )->identifier('bluenostrum.returnByReference.forbidden')->line($node->getStartLine())->build(),
        ];
    }
}
