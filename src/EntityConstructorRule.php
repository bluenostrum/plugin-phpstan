<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class EntityConstructorRule implements Rule
{
    private NamespacePatternMatcher $namespacePatternMatcher;

    /**
     * @param list<non-empty-string> $patterns        Namespace patterns to check
     * @param list<non-empty-string> $excludePatterns Namespace patterns to exclude
     */
    public function __construct(
        array $patterns,
        array $excludePatterns = [],
    ) {
        $this->namespacePatternMatcher = new NamespacePatternMatcher(
            patterns: $patterns,
            excludePatterns: $excludePatterns,
        );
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
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $className = $classReflection->getName();

        if (! $this->namespacePatternMatcher->matches($className)) {
            return [];
        }

        $classLike = $node->getOriginalNode();

        if (! $classLike instanceof Class_) {
            return [];
        }

        $errors          = [];
        $constructor     = null;
        $hasCreateMethod = false;

        foreach ($classLike->getMethods() as $classMethod) {
            if ($classMethod->name->toString() === '__construct') {
                $constructor = $classMethod;
            }

            if ($classMethod->name->toString() !== 'create') {
                continue;
            }

            if (! $classMethod->isStatic()) {
                continue;
            }

            if (! $classMethod->isPublic()) {
                continue;
            }

            $hasCreateMethod = true;
        }

        if ($classLike->isFinal()) {
            if ($constructor !== null && ! $constructor->isPrivate()) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf('Final entity %s must have private constructor', $className),
                )->identifier('bluenostrum.entity.constructorNotPrivate')->build();
            }

            if (! $hasCreateMethod) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf('Final entity %s must have public static create() method', $className),
                )->identifier('bluenostrum.entity.missingCreateMethod')->build();
            }
        }

        if ($classLike->isAbstract() && ($constructor !== null && ! $constructor->isProtected())) {
            $errors[] = RuleErrorBuilder::message(
                sprintf('Abstract entity %s must have protected constructor', $className),
            )->identifier('bluenostrum.entity.constructorNotProtected')->build();
        }

        return $errors;
    }
}
