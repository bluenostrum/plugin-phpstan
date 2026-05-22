<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function is_string;
use function sprintf;

/** @implements Rule<Variable> */
final readonly class NoSuperglobalRule implements Rule
{
    private const array FORBIDDEN_SUPERGLOBALS = [
        '_GET',
        '_POST',
        '_REQUEST',
        '_SERVER',
        '_ENV',
        '_FILES',
        '_COOKIE',
        '_SESSION',
        'GLOBALS',
    ];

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
        if (! is_string($node->name)) {
            return [];
        }

        if (! in_array($node->name, self::FORBIDDEN_SUPERGLOBALS, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Use of $%s is not allowed. Inject dependencies instead.',
                $node->name,
            ))->identifier('bluenostrum.superglobal.forbidden')->build(),
        ];
    }
}
