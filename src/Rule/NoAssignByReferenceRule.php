<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\AssignRef;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<AssignRef> */
final readonly class NoAssignByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return AssignRef::class;
    }

    /**
     * @param AssignRef $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Assignment by reference (=&) is not allowed.',
            )->identifier('bluenostrum.assignByReference.forbidden')->build(),
        ];
    }
}
