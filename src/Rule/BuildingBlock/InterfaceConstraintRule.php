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
final readonly class InterfaceConstraintRule implements Rule
{
    /** @param Rule<InClassNode> $innerRule */
    public function __construct(
        private Rule $innerRule,
        private string $requiredInterface,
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
        $classReflection = $node->getClassReflection();

        if ($classReflection->isInterface() || $classReflection->isTrait()) {
            return [];
        }

        if (! $classReflection->implementsInterface($this->requiredInterface)) {
            return [];
        }

        return $this->innerRule->processNode($node, $scope);
    }
}
