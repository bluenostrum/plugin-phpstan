<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function preg_match;

/** @implements Rule<FileNode> */
final readonly class NoInfectionSuppressionRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @param FileNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $nodeFinder = new NodeFinder();
        $allNodes   = $nodeFinder->find($node->getNodes(), static fn (): bool => true);

        $errors = [];
        $seen   = [];

        foreach ($allNodes as $allNode) {
            foreach ($allNode->getComments() as $comment) {
                $line = $comment->getStartLine();

                if (($seen[$line] ?? null) !== null) {
                    continue;
                }

                if (preg_match('/@infection-ignore/', $comment->getText()) !== 1) {
                    continue;
                }

                $seen[$line] = true;

                $errors[] = RuleErrorBuilder::message(
                    'Suppressing Infection mutations with @infection-ignore is not allowed.',
                )->identifier('bluenostrum.infectionSuppression.forbidden')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
