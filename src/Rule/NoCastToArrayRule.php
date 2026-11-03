<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Cast\Array_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Array_> */
final readonly class NoCastToArrayRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Array_::class;
    }

    /**
     * @param Array_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Casting to array with (array) is not allowed. Use explicit array construction instead.',
            )->identifier('bluenostrum.castToArray.forbidden')->build(),
        ];
    }
}
