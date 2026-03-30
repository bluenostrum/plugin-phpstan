<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function preg_match;
use function sprintf;

/** @implements Rule<Node> */
final readonly class NoSuppressedErrorRule implements Rule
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
        return Node::class;
    }

    /**
     * @param Node $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $comments = $node->getComments();

        if ($comments === []) {
            return [];
        }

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

        $errors = [];

        foreach ($comments as $comment) {
            $text = $comment->getText();

            if (preg_match('/@phpstan-ignore/', $text) === 1) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Suppressing PHPStan errors with @phpstan-ignore is not allowed in %s.',
                    $className,
                ))->identifier('bluenostrum.suppression.forbidden')
                    ->line($comment->getStartLine())
                    ->build();
            }

            if (preg_match('/@psalm-suppress/', $text) === 1) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    'Suppressing Psalm errors with @psalm-suppress is not allowed in %s.',
                    $className,
                ))->identifier('bluenostrum.suppression.forbidden')
                    ->line($comment->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}
