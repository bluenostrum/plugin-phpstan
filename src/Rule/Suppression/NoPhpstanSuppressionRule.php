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

/**
 * Non-ignorable, since the error lands on the comment's own line, which the very ignore comment
 * it reports would otherwise silence.
 *
 * @implements Rule<FileNode>
 */
final readonly class NoPhpstanSuppressionRule implements Rule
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
                if (preg_match('/@phpstan-ignore/', $comment->getText()) !== 1) {
                    continue;
                }

                $lines[] = $comment->getStartLine();
            }
        }

        $errors = [];

        foreach (array_unique($lines) as $line) {
            $errors[] = RuleErrorBuilder::message(
                'Suppressing PHPStan errors with @phpstan-ignore is not allowed.',
            )->identifier('bluenostrum.suppression.phpstan')
                ->line($line)
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }
}
