<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function preg_match;

/**
 * Requires concrete classes to declare a given PHP attribute.
 *
 * Interfaces, traits, and abstract classes are skipped — the requirement
 * targets instantiable classes only. Namespaces matching an exclude
 * pattern are exempt (e.g. test fixtures). The attribute must be declared
 * on the class itself; PHP attributes are not inherited.
 *
 * Building block — compose with {@see InterfaceConstraintRule} to scope
 * the requirement to implementors of a specific interface.
 *
 * @implements Rule<InClassNode>
 */
final readonly class RequiredAttributeRule implements Rule
{
    /**
     * @param class-string           $attributeClass
     * @param non-empty-string       $identifier
     * @param non-empty-string       $message
     * @param list<non-empty-string> $excludePatterns namespace regexes exempt from the requirement
     */
    public function __construct(
        private string $attributeClass,
        private string $identifier,
        private string $message,
        private array $excludePatterns = [],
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

        if ($classReflection->isInterface() || $classReflection->isTrait() || $classReflection->isAbstract()) {
            return [];
        }

        $className = $classReflection->getName();

        foreach ($this->excludePatterns as $excludePattern) {
            if (preg_match($excludePattern, $className) === 1) {
                return [];
            }
        }

        foreach ($classReflection->getNativeReflection()->getAttributes() as $attribute) {
            if ($attribute->getName() === $this->attributeClass) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message($this->message)
                ->identifier($this->identifier)
                ->build(),
        ];
    }
}
