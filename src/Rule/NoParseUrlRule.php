<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<FuncCall> */
final readonly class NoParseUrlRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @param FuncCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        if ($node->name->toLowerString() !== 'parse_url') {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Use of parse_url() is not allowed. Use the Uri extension (Uri\Rfc3986Uri) instead.',
            )->identifier('bluenostrum.parseUrl.forbidden')->build(),
        ];
    }
}
