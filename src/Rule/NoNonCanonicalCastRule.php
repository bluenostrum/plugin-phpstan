<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\Cast\Bool_;
use PhpParser\Node\Expr\Cast\Double;
use PhpParser\Node\Expr\Cast\Int_;
use PhpParser\Node\Expr\Cast\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<Cast> */
final readonly class NoNonCanonicalCastRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return Cast::class;
    }

    /**
     * @param Cast $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        /** @psalm-var int $kind */
        $kind = $node->getAttribute('kind');

        $result = match (true) {
            $node instanceof Int_ && $kind === Int_::KIND_INTEGER => ['(integer)', '(int)'],
            $node instanceof Bool_ && $kind === Bool_::KIND_BOOLEAN => ['(boolean)', '(bool)'],
            $node instanceof Double && $kind === Double::KIND_DOUBLE => ['(double)', '(float)'],
            $node instanceof String_ && $kind === String_::KIND_BINARY => ['(binary)', '(string)'],
            default => null,
        };

        if ($result === null) {
            return [];
        }

        [$deprecated, $replacement] = $result;

        return [
            RuleErrorBuilder::message(sprintf(
                'Non-canonical cast %s is deprecated. Use %s instead.',
                $deprecated,
                $replacement,
            ))->identifier('bluenostrum.nonCanonicalCast.forbidden')->build(),
        ];
    }
}
