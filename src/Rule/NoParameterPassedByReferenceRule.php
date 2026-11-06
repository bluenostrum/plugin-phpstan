<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Param;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Param> */
final readonly class NoParameterPassedByReferenceRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Param::class;
    }

    /**
     * @param Param $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->byRef) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Parameter passed by reference (&) is not allowed.',
            )->identifier('bluenostrum.parameterByReference.forbidden')->build(),
        ];
    }
}
