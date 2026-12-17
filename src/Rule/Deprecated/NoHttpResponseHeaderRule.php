<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Deprecated;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Variable> */
final readonly class NoHttpResponseHeaderRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Variable::class;
    }

    /**
     * @param Variable $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name !== 'http_response_header') {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Use of $http_response_header is deprecated. Use an HTTP client instead.',
            )->identifier('bluenostrum.deprecated.httpResponseHeader')->build(),
        ];
    }
}
