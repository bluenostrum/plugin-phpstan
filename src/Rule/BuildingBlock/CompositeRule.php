<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\CollectedDataEmitter;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/** @implements Rule<InClassNode> */
final readonly class CompositeRule implements Rule
{
    /** @param list<Rule<InClassNode>> $rules */
    public function __construct(
        private array $rules,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode                                                      $node
     * @param CollectedDataEmitter&DependencyTracker&NodeCallbackInvoker&Scope $scope
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        foreach ($this->rules as $rule) {
            $errors = [...$errors, ...$rule->processNode($node, $scope)];
        }

        return $errors;
    }
}
