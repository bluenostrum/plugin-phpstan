<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Suppression;

use Override;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_unique;
use function preg_match;

/** @implements Rule<FileNode> */
final readonly class NoPsalmSuppressionRule implements Rule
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

        $allNodes = $nodeFinder->find($node->getNodes(), static fn (): bool => true);

        $lines = [];

        foreach ($allNodes as $allNode) {
            foreach ($allNode->getComments() as $comment) {
                if (preg_match('/@psalm-suppress/', $comment->getText()) !== 1) {
                    continue;
                }

                $lines[] = $comment->getStartLine();
            }
        }

        $errors = [];

        foreach (array_unique($lines) as $line) {
            $errors[] = RuleErrorBuilder::message(
                'Suppressing Psalm errors with @psalm-suppress is not allowed.',
            )->identifier('bluenostrum.suppression.psalm')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
