<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class NoMagicMethodRule implements Rule
{
    private const array FORBIDDEN_MAGIC_METHODS = [
        '__get',
        '__set',
        '__call',
        '__callStatic',
        '__isset',
        '__unset',
    ];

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

        if ($classReflection->isInterface() || $classReflection->isTrait()) {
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

        $errors = [];

        foreach ($classLike->getMethods() as $method) {
            $methodName = $method->name->toString();

            if (! in_array($methodName, self::FORBIDDEN_MAGIC_METHODS, true)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Magic method %s() is not allowed in %s. Avoid magic methods to preserve type safety.',
                $methodName,
                $className,
            ))->identifier('bluenostrum.magicMethod.forbidden')->build();
        }

        return $errors;
    }
}
