<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Switch_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Switch_> */
final readonly class NoSwitchRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Switch_::class;
    }

    /**
     * @param Switch_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of switch is not allowed. Use match expression instead.',
            )->identifier('bluenostrum.construct.switch')->build(),
        ];
    }
}
