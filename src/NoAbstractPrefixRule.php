<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function str_starts_with;

/** @implements Rule<InClassNode> */
final readonly class NoAbstractPrefixRule implements Rule
{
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

        if (! $classReflection->isAbstract() || $classReflection->isInterface() || $classReflection->isTrait()) {
            return [];
        }

        $shortClassName = $classReflection->getNativeReflection()->getShortName();

        if (! str_starts_with($shortClassName, 'Abstract')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                "Abstract class '%s' must not use the 'Abstract' prefix. The abstract keyword is sufficient.",
                $classReflection->getDisplayName(),
            ))->identifier('bluenostrum.abstractPrefix.forbidden')->build(),
        ];
    }
}
