<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Enum_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<InClassNode> */
final readonly class EnumBackedTypeRule implements Rule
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
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        if (! $classReflection->isEnum()) {
            return [];
        }

        $classLike = $node->getOriginalNode();

        if (! $classLike instanceof Enum_) {
            return [];
        }

        if ($classLike->scalarType instanceof Node) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Enum %s must be backed by a scalar type (string or int) to ensure serialization compatibility.',
                $classReflection->getName(),
            ))->identifier('bluenostrum.enum.mustBeBacked')->build(),
        ];
    }
}
