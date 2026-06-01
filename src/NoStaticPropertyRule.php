<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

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
final readonly class NoStaticPropertyRule implements Rule
{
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

        $className = $classReflection->getDisplayName();
        $errors    = [];

        /** @var list<ReflectionProperty> $properties */
        $properties = $classReflection->getNativeReflection()->getProperties();

        foreach ($properties as $property) {
            if ($property->getDeclaringClass()->getName() !== $classReflection->getName()) {
                continue;
            }

            if (! $property->isStatic()) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                "Static property '$%s' in class '%s' is not allowed. Avoid mutable shared state.",
                $property->getName(),
                $className,
            ))->identifier('bluenostrum.staticProperty.forbidden')->build();
        }

        return $errors;
    }
}
