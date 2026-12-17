<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Type;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\BetterReflection\Reflection\Adapter\ReflectionProperty;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;

use function array_filter;
use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class DateTimeImmutableOnlyRule implements Rule
{
    public function __construct(
        private string $identifier = 'bluenostrum.type.dateTimeImmutable',
    ) {
    }

    /** @return list<IdentifierRuleError> */
    private function checkDeclaredMethod(
        ClassReflection $classReflection,
        string $declaringClass,
        string $methodName,
    ): array {
        if ($declaringClass !== $classReflection->getName() || ! $classReflection->hasNativeMethod($methodName)) {
            return [];
        }

        return $this->checkMethodTypes($classReflection->getNativeMethod($methodName), $classReflection);
    }

    /** @return list<IdentifierRuleError> */
    private function checkMethodTypes(MethodReflection $methodReflection, ClassReflection $classReflection): array
    {
        $errors = [];

        // Check parameters
        foreach ($methodReflection->getVariants() as $parametersAcceptor) {
            foreach ($parametersAcceptor->getParameters() as $parameter) {
                $parameterType = $parameter->getType();

                $forbiddenType = $this->findForbiddenDateTimeType($parameterType);

                if ($forbiddenType === null) {
                    continue;
                }

                $errors[] = RuleErrorBuilder::message(
                    sprintf(
                        "Method '%s::%s()' parameter '\$%s' uses '%s' but only DateTimeImmutable " .
                        '(or classes extending it) are allowed.',
                        $classReflection->getDisplayName(),
                        $methodReflection->getName(),
                        $parameter->getName(),
                        $forbiddenType,
                    ),
                )->identifier($this->identifier)->build();
            }

            $errors = [
                ...$errors,
                ...$this->checkReturnType($parametersAcceptor->getReturnType(), $methodReflection, $classReflection),
            ];
        }

        return $errors;
    }

    /** @return list<IdentifierRuleError> */
    private function checkPropertyType(
        PropertyReflection $propertyReflection,
        ClassReflection $classReflection,
        string $propertyName,
    ): array {
        $propertyType = $propertyReflection->getReadableType();

        $forbiddenType = $this->findForbiddenDateTimeType($propertyType);

        if ($forbiddenType === null) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                "Property '%s::\$%s' uses '%s' but only DateTimeImmutable (or classes extending it) are allowed.",
                $classReflection->getDisplayName(),
                $propertyName,
                $forbiddenType,
            ))->identifier($this->identifier)->build(),
        ];
    }

    /** @return list<IdentifierRuleError> */
    private function checkReturnType(
        Type $returnType,
        MethodReflection $methodReflection,
        ClassReflection $classReflection,
    ): array {
        $forbiddenType = $this->findForbiddenDateTimeType($returnType);

        if ($forbiddenType === null) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    "Method '%s::%s()' return type uses '%s' but only DateTimeImmutable " .
                    '(or classes extending it) are allowed.',
                    $classReflection->getDisplayName(),
                    $methodReflection->getName(),
                    $forbiddenType,
                ),
            )->identifier($this->identifier)->build(),
        ];
    }

    /**
     * Finds forbidden DateTime types. Returns the type name if found, null otherwise.
     */
    private function findForbiddenDateTimeType(Type $type): string|null
    {
        // Handle union types (e.g., DateTime|null)
        if ($type instanceof UnionType) {
            foreach ($type->getTypes() as $innerType) {
                $forbiddenType = $this->findForbiddenDateTimeType($innerType);

                if ($forbiddenType !== null) {
                    return $forbiddenType;
                }
            }

            return null;
        }

        $classNames = $type->getObjectClassNames();

        if ($classNames === []) {
            return null;
        }

        $className = $classNames[0];

        // Ignore if not related to DateTime at all
        if (! $this->isDateTimeRelated($className)) {
            return null;
        }

        // Check if it's DateTimeImmutable or extends it
        $objectType = new ObjectType(DateTimeImmutable::class);

        if ($objectType->isSuperTypeOf($type)->yes()) {
            return null; // Allowed
        }

        return $className;
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * Checks if a class name is related to DateTime types.
     */
    private function isDateTimeRelated(string $className): bool
    {
        $dateTimeInterfaceType = new ObjectType(DateTimeInterface::class);

        $classType = new ObjectType($className);

        return $dateTimeInterfaceType->isSuperTypeOf($classType)->yes();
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

        $className = $classReflection->getName();

        // Check the properties the class declares using native reflection, then get PHPStan property
        $nativeProperties = array_filter(
            $classReflection->getNativeReflection()->getProperties(),
            static fn (ReflectionProperty $nativeProperty): bool => $nativeProperty->getDeclaringClass()->getName()
                === $className,
        );

        foreach ($nativeProperties as $nativeProperty) {
            $propertyName = $nativeProperty->getName();

            $property = $classReflection->getNativeProperty($propertyName);

            $errors = [...$errors, ...$this->checkPropertyType($property, $classReflection, $propertyName)];
        }

        // Check methods using native reflection, then get PHPStan method
        $nativeMethods = $classReflection->getNativeReflection()->getMethods();

        foreach ($nativeMethods as $nativeMethod) {
            $errors = [
                ...$errors,
                ...$this->checkDeclaredMethod(
                    $classReflection,
                    $nativeMethod->getDeclaringClass()->getName(),
                    $nativeMethod->getName(),
                ),
            ];
        }

        return $errors;
    }
}
