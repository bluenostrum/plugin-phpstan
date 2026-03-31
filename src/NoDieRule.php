<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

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
        $keyword = $node->kind === Exit_::KIND_DIE ? 'die' : 'exit';

        return [
            RuleErrorBuilder::message(sprintf(
                'Call to %s() is not allowed. Throw an exception instead.',
                $keyword,
            ))->identifier('bluenostrum.die.forbidden')->build(),
        ];
    }
}
