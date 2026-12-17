<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Catch_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Catch_> */
final readonly class NoEmptyCatchRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Catch_::class;
    }

    /**
     * @param Catch_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->stmts !== []) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Empty catch block is not allowed. Handle the exception, log it, or re-throw.',
            )->identifier('bluenostrum.construct.emptyCatch')->build(),
        ];
    }
}
