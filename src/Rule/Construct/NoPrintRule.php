<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Print_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Print_> */
final readonly class NoPrintRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Print_::class;
    }

    /**
     * @param Print_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of print is not allowed.',
            )->identifier('bluenostrum.construct.print')->build(),
        ];
    }
}
