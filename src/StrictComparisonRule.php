<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<Node> */
final readonly class StrictComparisonRule implements Rule
{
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
        if (! $node instanceof Equal && ! $node instanceof NotEqual) {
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

        if ($node instanceof Equal) {
            return [
                RuleErrorBuilder::message(
                    sprintf(
                        'Loose comparison (==) is not allowed in %s. Use strict comparison (===) instead.',
                        $className,
                    ),
                )->identifier('bluenostrum.comparison.loose')->build(),
            ];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Loose comparison (!=) is not allowed in %s. Use strict comparison (!==) instead.',
                    $className,
                ),
            )->identifier('bluenostrum.comparison.loose')->build(),
        ];
    }
}
