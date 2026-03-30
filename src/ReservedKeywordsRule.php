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
use function str_contains;
use function strrpos;
use function substr;

/** @implements Rule<InClassNode> */
final readonly class ReservedKeywordsRule implements Rule
{
    private NamespacePatternMatcher $namespacePatternMatcher;

    /**
     * @param list<non-empty-string> $patterns         Regex patterns to match namespaces
     * @param list<string>           $reservedKeywords Keywords to check for
     * @param list<non-empty-string> $excludePatterns  Namespace patterns to exclude
     */
    public function __construct(
        array $patterns,
        private array $reservedKeywords,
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

        if ($classLike->isAbstract()) {
            return [];
        }

        $lastBackslashPosition = strrpos($className, '\\');

        $shortClassName = $lastBackslashPosition !== false
            ? substr($className, $lastBackslashPosition + 1)
            : $className;

        foreach ($this->reservedKeywords as $reservedKeyword) {
            if (str_contains($shortClassName, $reservedKeyword)) {
                return [
                    RuleErrorBuilder::message(
                        sprintf(
                            'Class name cannot contain reserved keyword "%s" in %s.',
                            $reservedKeyword,
                            $className,
                        ),
                    )->identifier('bluenostrum.reservedKeywords.forbidden')->build(),
                ];
            }
        }

        return [];
    }
}
