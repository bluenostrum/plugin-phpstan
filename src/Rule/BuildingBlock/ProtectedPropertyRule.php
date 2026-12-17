<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionProperty;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class ProtectedPropertyRule implements Rule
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

        if ($classReflection->isInterface() || $classReflection->isTrait()) {
            return [];
        }

        $errors = [];

        $className = $classReflection->getDisplayName();

        /** @var list<ReflectionProperty> $properties */
        $properties = $classReflection->getNativeReflection()->getProperties();

        foreach ($properties as $property) {
            if ($property->getDeclaringClass()->getName() !== $classReflection->getName()) {
                continue;
            }

            if ($property->isPrivate()) {
                continue;
            }

            if ($property->isProtected()) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                "Class '%s' property '$%s' is public but must be protected or private.",
                $className,
                $property->getName(),
            ))->identifier($this->identifier)->build();
        }

        return $errors;
    }
}
