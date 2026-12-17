<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Exit_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Exit_> */
final readonly class NoDieRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Exit_::class;
    }

    /**
     * @param Exit_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Call to die/exit is not allowed. Throw an exception instead.',
            )->identifier('bluenostrum.construct.die')->build(),
        ];
    }
}
