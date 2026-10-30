<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

use function sprintf;
use function strrchr;
use function substr;

/**
 * Restricts a PHP attribute to classes implementing a given interface.
 *
 * Selects classes by attribute ("a class carrying #[A] must implement X"),
 * the opposite direction of {@see InterfaceConstraintRule}, which selects
 * classes by interface. An attribute matches when it is the configured
 * attribute class or extends/implements it, so a parent type covers a whole
 * family of attributes. Attribute names are resolved through PHPStan's
 * reflection, so miscased references match.
 *
 * Abstract classes, interfaces and traits carrying the attribute are always
 * reported: PHP attributes are not inherited, so on those it is misplaced.
 * The rule visits class-like declarations rather than `InClassNode`, which
 * PHPStan never emits for a trait declaration. Anonymous classes are not
 * checked ({@see NoAnonymousClassRule} forbids them).
 *
 * Building block — register one instance per attribute.
 *
 * @implements Rule<ClassLike>
 */
final readonly class AttributeTargetRule implements Rule
{
    /**
     * @param class-string $attributeClass    the attribute, or a parent type of the attributes to restrict
     * @param class-string $requiredInterface the interface a class carrying the attribute must implement
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private string $attributeClass,
        private string $requiredInterface,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    /** Null when the class may carry any matching attribute, since the verdict depends on the class alone. */
    private function misplacementMessage(ClassReflection $classReflection, string $attributeName): string|null
    {
        $kind = match (true) {
            $classReflection->isInterface() => 'an interface',
            $classReflection->isTrait() => 'a trait',
            $classReflection->isAbstract() => 'abstract',
            default => null,
        };

        if ($kind !== null) {
            return sprintf(
                '#[%s] may only be declared on a concrete class implementing %s; %s is %s.',
                $attributeName,
                $this->requiredInterface,
                $classReflection->getName(),
                $kind,
            );
        }

        if ($classReflection->implementsInterface($this->requiredInterface)) {
            return null;
        }

        return sprintf(
            '#[%s] may only be declared on a class implementing %s; %s does not.',
            $attributeName,
            $this->requiredInterface,
            $classReflection->getName(),
        );
    }

    /**
     * @param ClassLike $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->attrGroups === [] || $node->namespacedName === null) {
            return [];
        }

        $className = $node->namespacedName->toString();

        if (! $this->reflectionProvider->hasClass($className)) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $attributeType   = new ObjectType($this->attributeClass);
        $errors          = [];

        foreach ($classReflection->getNativeReflection()->getAttributes() as $attribute) {
            $declaredType = new ObjectType($attribute->getName());

            if (! $attributeType->isSuperTypeOf($declaredType)->yes()) {
                continue;
            }

            $message = $this->misplacementMessage($classReflection, $this->shortName($attribute->getName()));

            if ($message === null) {
                return [];
            }

            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('bluenostrum.attribute.target')
                ->build();
        }

        return $errors;
    }

    /** @param string $attributeName a known class, possibly miscased */
    private function shortName(string $attributeName): string
    {
        $className = $this->reflectionProvider->getClass($attributeName)->getName();
        $separator = strrchr($className, '\\');

        if ($separator === false) {
            return $className;
        }

        return substr($separator, 1);
    }
}
