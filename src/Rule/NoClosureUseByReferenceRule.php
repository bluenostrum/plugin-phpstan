<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Closure;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Closure> */
final readonly class NoClosureUseByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Closure::class;
    }

    /**
     * @param Closure $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];

        foreach ($node->uses as $use) {
            if (! $use->byRef) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(
                'Closure use by reference (&) is not allowed.',
            )->identifier('bluenostrum.closureUseByReference.forbidden')->line($use->getStartLine())->build();
        }

        return $errors;
    }
}
