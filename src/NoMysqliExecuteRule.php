<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FuncCall> */
final readonly class NoMysqliExecuteRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @param FuncCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        if ($node->name->toLowerString() !== 'mysqli_execute') {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Use of mysqli_execute() is deprecated. Use mysqli_stmt_execute() instead.',
            )->identifier('bluenostrum.mysqliExecute.forbidden')->build(),
        ];
    }
}
