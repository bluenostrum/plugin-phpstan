<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Global_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<Global_> */
final readonly class NoGlobalKeywordRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Global_::class;
    }

    /**
     * @param Global_ $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'Use of the global keyword is not allowed. Inject dependencies instead.',
            )->identifier('bluenostrum.construct.globalKeyword')->build(),
        ];
    }
}
