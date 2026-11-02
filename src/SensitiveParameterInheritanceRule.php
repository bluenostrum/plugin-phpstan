<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_filter;
use function array_key_exists;
use function array_map;
use function sprintf;

/**
 * Requires a method to keep #[\SensitiveParameter] on every parameter its
 * parent class or an interface marks: PHP does not inherit the attribute and
 * redacts only by the frame that runs, so an unmarked override exposes the
 * value in traces. Parameters are matched by position, as PHP matches them.
 *
 * A constructor is compared only with interfaces, never with a parent class.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class SensitiveParameterInheritanceRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.security.sensitiveParameterInherited';

    private SensitiveParameterMarker $sensitiveParameterMarker;

    public function __construct()
    {
        $this->sensitiveParameterMarker = new SensitiveParameterMarker();
    }

    /** @return list<ExtendedMethodReflection> */
    private function ancestorMethods(ClassReflection $classReflection, string $methodName): array
    {
        $ancestors = [];

        foreach ($classReflection->getInterfaces() as $interface) {
            if (! $interface->hasNativeMethod($methodName)) {
                continue;
            }

            $ancestors[] = $interface->getNativeMethod($methodName);
        }

        if ($methodName === '__construct') {
            return $ancestors;
        }

        $parentMethods = array_map(
            static fn (ClassReflection $parent): ExtendedMethodReflection => $parent->getNativeMethod($methodName),
            array_filter(
                $classReflection->getParents(),
                static fn (ClassReflection $parent): bool => $parent->hasNativeMethod($methodName),
            ),
        );

        return [
            ...$ancestors,
            ...array_filter(
                $parentMethods,
                static fn (ExtendedMethodReflection $parentMethod): bool => ! $parentMethod->isPrivate(),
            ),
        ];
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    /** @param list<ExtendedMethodReflection> $ancestors */
    private function markingAncestor(array $ancestors, int $position): ExtendedMethodReflection|null
    {
        foreach ($ancestors as $ancestor) {
            foreach ($ancestor->getVariants() as $variant) {
                $parameters = $variant->getParameters();

                if (
                    array_key_exists($position, $parameters)
                    && $this->sensitiveParameterMarker->isMarked($parameters[$position])
                ) {
                    return $ancestor;
                }
            }
        }

        return null;
    }

    /**
     * @param InClassMethodNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $phpMethodFromParserNodeReflection = $node->getMethodReflection();
        $ancestors                         = $this->ancestorMethods(
            $node->getClassReflection(),
            $phpMethodFromParserNodeReflection->getName(),
        );

        $paramNodes = $node->getOriginalNode()->params;
        $errors     = [];

        $parameters = $phpMethodFromParserNodeReflection->getOnlyVariant()->getParameters();

        foreach ($parameters as $position => $extendedParameterReflection) {
            if ($this->sensitiveParameterMarker->isMarked($extendedParameterReflection)) {
                continue;
            }

            $marking = $this->markingAncestor($ancestors, $position);

            if (! $marking instanceof ExtendedMethodReflection) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Parameter $%s of %s::%s() must be marked #[\SensitiveParameter] like %s::%s() marks it;'
                . ' PHP does not inherit the attribute.',
                $extendedParameterReflection->getName(),
                $node->getClassReflection()->getDisplayName(),
                $phpMethodFromParserNodeReflection->getName(),
                $marking->getDeclaringClass()->getDisplayName(),
                $marking->getName(),
            ))
                ->identifier(self::IDENTIFIER)
                ->line(($paramNodes[$position] ?? $node->getOriginalNode())->getStartLine())
                ->build();
        }

        return $errors;
    }
}
