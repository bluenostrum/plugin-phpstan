<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Declare_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FileNode> */
final readonly class DeclareStrictTypesRule implements Rule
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
        $nodes     = $node->getNodes();
        $firstNode = $nodes[0] ?? null;

        if (! $firstNode instanceof Node) {
            return [];
        }

        foreach ($nodes as $stmt) {
            if (! $stmt instanceof Declare_) {
                continue;
            }

            foreach ($stmt->declares as $declare) {
                if (
                    $declare->key->toString() === 'strict_types'
                    && $declare->value instanceof Node\Scalar\Int_
                    && $declare->value->value === 1
                ) {
                    return [];
                }
            }
        }

        return [
            RuleErrorBuilder::message(
                'File is missing declare(strict_types=1).',
            )->identifier('bluenostrum.strictTypes.missing')
                ->line($firstNode->getStartLine())
                ->build(),
        ];
    }
}
