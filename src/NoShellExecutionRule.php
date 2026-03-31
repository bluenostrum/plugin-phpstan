<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\ShellExec;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function sprintf;

/** @implements Rule<Node> */
final readonly class NoShellExecutionRule implements Rule
{
    private const array FORBIDDEN_FUNCTIONS = [
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'proc_open',
        'popen',
    ];

    #[Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @param Node $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof ShellExec) {
            return [
                RuleErrorBuilder::message(
                    'Use of backtick shell execution is not allowed. Use Process component instead.',
                )->identifier('bluenostrum.shellExecution.forbidden')->build(),
            ];
        }

        if (! $node instanceof FuncCall) {
            return [];
        }

        if (! $node->name instanceof Name) {
            return [];
        }

        $functionName = $node->name->toLowerString();

        if (! in_array($functionName, self::FORBIDDEN_FUNCTIONS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Call to %s() is not allowed. Use Process component instead.',
                $functionName,
            ))->identifier('bluenostrum.shellExecution.forbidden')->build(),
        ];
    }
}
