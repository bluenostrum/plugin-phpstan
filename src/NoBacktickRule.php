<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ShellExec;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ShellExec> */
final readonly class NoBacktickRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return ShellExec::class;
    }

    /**
     * @param ShellExec $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of backtick shell execution is not allowed. Use Process component instead.',
            )->identifier('bluenostrum.backtick.forbidden')->build(),
        ];
    }
}
