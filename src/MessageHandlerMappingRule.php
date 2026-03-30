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

use function file_exists;
use function sprintf;
use function str_replace;

/** @implements Rule<InClassNode> */
final readonly class MessageHandlerMappingRule implements Rule
{
    private NamespacePatternMatcher $namespacePatternMatcher;

    /**
     * @param list<non-empty-string> $patterns         Namespace patterns to match message classes
     * @param string                 $sourceSegment    Path segment to replace (e.g., '/Command/')
     * @param string                 $handlerSegment   Replacement path segment (e.g., '/CommandHandler/')
     * @param string                 $identifier       PHPStan error identifier
     * @param string                 $messageTypeLabel Human-readable label for error messages (e.g., 'Command')
     */
    public function __construct(
        array $patterns,
        private string $sourceSegment,
        private string $handlerSegment,
        private string $identifier,
        private string $messageTypeLabel,
    ) {
        $this->namespacePatternMatcher = new NamespacePatternMatcher(patterns: $patterns);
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

        $fileName = $classReflection->getFileName();
        if ($fileName === null) {
            return [];
        }

        $handlerPath = str_replace($this->sourceSegment, $this->handlerSegment, $fileName);
        if (file_exists($handlerPath)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    '%s class %s must have a corresponding %sHandler at %s',
                    $this->messageTypeLabel,
                    $className,
                    $this->messageTypeLabel,
                    $handlerPath,
                ),
            )->identifier($this->identifier)->build(),
        ];
    }
}
