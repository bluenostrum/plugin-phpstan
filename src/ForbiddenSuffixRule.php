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

use function sprintf;
use function str_ends_with;

/** @implements Rule<InClassNode> */
final readonly class ForbiddenSuffixRule implements Rule
{
    /** @param list<non-empty-string> $forbiddenSuffixes */
    public function __construct(
        private array $forbiddenSuffixes,
        private string $identifier,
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

        if ($classReflection->isInterface() || $classReflection->isTrait()) {
            return [];
        }

        $className = $classReflection->getDisplayName();

        $shortClassName = $classReflection->getNativeReflection()->getShortName();

        foreach ($this->forbiddenSuffixes as $forbiddenSuffix) {
            if (str_ends_with($shortClassName, $forbiddenSuffix)) {
                return [
                    RuleErrorBuilder::message(sprintf(
                        "Class '%s' must not end with '%s' suffix.",
                        $className,
                        $forbiddenSuffix,
                    ))->identifier($this->identifier)->build(),
                ];
            }
        }

        return [];
    }
}
