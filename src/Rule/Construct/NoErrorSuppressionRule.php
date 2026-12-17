<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ErrorSuppress;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<ErrorSuppress> */
final readonly class NoErrorSuppressionRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return ErrorSuppress::class;
    }

    /**
     * @param ErrorSuppress $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of the @ error suppression operator is not allowed. Handle errors explicitly.',
            )->identifier('bluenostrum.construct.errorSuppression')->build(),
        ];
    }
}
