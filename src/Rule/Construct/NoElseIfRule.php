<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\ElseIf_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ElseIf_> */
final readonly class NoElseIfRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return ElseIf_::class;
    }

    /**
     * @param ElseIf_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of elseif is not allowed. Use early returns instead.',
            )->identifier('bluenostrum.construct.elseIf')->build(),
        ];
    }
}
