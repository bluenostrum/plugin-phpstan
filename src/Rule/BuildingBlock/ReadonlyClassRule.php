<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class ReadonlyClassRule implements Rule
{
    public function __construct(
        private string $identifier,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();

        if ($classReflection->isInterface() || $classReflection->isTrait() || $classReflection->isEnum()) {
            return [];
        }

        if ($classReflection->isReadOnly()) {
            return [];
        }

        $className = $classReflection->getDisplayName();

        return [
            RuleErrorBuilder::message(sprintf(
                "Class '%s' must be readonly.",
                $className,
            ))->identifier($this->identifier)->build(),
        ];
    }
}
