<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Scalar\InterpolatedString;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/** @implements Rule<InterpolatedString> */
final readonly class NoStringInterpolationRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return InterpolatedString::class;
    }

    /**
     * @param InterpolatedString $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return [
            RuleErrorBuilder::message(
                'String interpolation is not allowed. Use sprintf() instead.',
            )->identifier('bluenostrum.construct.stringInterpolation')->build(),
        ];
    }
}
