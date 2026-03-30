<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use bluenostrum\Core\EventSourcing\DeletionAwareAggregate;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

use function sprintf;

/** @implements Rule<MethodCall> */
final readonly class DeletionEventRecordingRule implements Rule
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
        return MethodCall::class;
    }

    /**
     * @param MethodCall $node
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

        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();

        if ($methodName !== 'recordEntityDeleted') {
            return [];
        }

        $callerType = $scope->getType($node->var);

        $isDeletionAwareAggregate = new ObjectType(DeletionAwareAggregate::class)
            ->isSuperTypeOf($callerType)
            ->yes();

        if (! $isDeletionAwareAggregate) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Manual call to recordEntityDeleted() is not allowed in %s. '
                    . 'Use $entityManager->remove($entity) instead; '
                    . 'EventSourcingSubscriber records the deletion event automatically.',
                    $className,
                ),
            )->identifier('bluenostrum.deletion.manualEventRecording')->build(),
        ];
    }
}
