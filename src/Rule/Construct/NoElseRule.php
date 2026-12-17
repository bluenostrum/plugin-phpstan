<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Else_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Else_> */
final readonly class NoElseRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Else_::class;
    }

    /**
     * @param Else_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of else is not allowed. Use early returns instead.',
            )->identifier('bluenostrum.construct.else')->build(),
        ];
    }
}
