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

use function in_array;
use function sprintf;

/** @implements Rule<FuncCall> */
final readonly class NoNoopResourceCloseRule implements Rule
{
    private const array FORBIDDEN_FUNCTIONS = [
        'curl_close',
        'curl_share_close',
        'xml_parser_free',
        'finfo_close',
        'imagedestroy',
    ];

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

        $functionName = $node->name->toLowerString();

        if (! in_array($functionName, self::FORBIDDEN_FUNCTIONS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Use of %s() is not allowed. Remove the call and let the object be destroyed automatically.',
                $functionName,
            ))->identifier('bluenostrum.noopResourceClose.forbidden')->build(),
        ];
    }
}
