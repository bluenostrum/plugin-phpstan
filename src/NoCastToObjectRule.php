<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Cast\Object_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Object_> */
final readonly class NoCastToObjectRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Object_::class;
    }

    /**
     * @param Object_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Casting to object with (object) is not allowed. Use a typed class instead.',
            )->identifier('bluenostrum.castToObject.forbidden')->build(),
        ];
    }
}
