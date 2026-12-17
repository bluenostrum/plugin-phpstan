<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Naming;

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
final readonly class NoInterfaceSuffixRule implements Rule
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

        if (! $classReflection->isInterface()) {
            return [];
        }

        $shortClassName = $classReflection->getNativeReflection()->getShortName();

        if (! str_ends_with($shortClassName, 'Interface')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                "Interface '%s' must not use the 'Interface' suffix.",
                $classReflection->getDisplayName(),
            ))->identifier('bluenostrum.naming.interfaceSuffix')->build(),
        ];
    }
}
