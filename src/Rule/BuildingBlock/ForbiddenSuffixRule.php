<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function str_ends_with;
use function strtolower;

/**
 * Bans the given class-name suffixes.
 *
 * PHP class names are case-insensitive, so the comparison is too: a
 * miscased suffix (`CreateUserHANDLER`) is reported just like the
 * canonical spelling. The configured suffixes are lowered once at
 * construction, so a miscased configuration entry matches as well.
 *
 * @implements Rule<InClassNode>
 */
final readonly class ForbiddenSuffixRule implements Rule
{
    /** @var list<array{lowered: string, original: non-empty-string}> */
    private array $forbiddenSuffixes;

    /** @param list<non-empty-string> $forbiddenSuffixes */
    public function __construct(
        array $forbiddenSuffixes,
        private string $identifier,
    ) {
        $normalisedSuffixes = [];

        foreach ($forbiddenSuffixes as $forbiddenSuffix) {
            $normalisedSuffixes[] = [
                'lowered' => strtolower($forbiddenSuffix),
                'original' => $forbiddenSuffix,
            ];
        }

        $this->forbiddenSuffixes = $normalisedSuffixes;
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();

        if ($classReflection->isInterface() || $classReflection->isTrait()) {
            return [];
        }

        $className = $classReflection->getDisplayName();

        $loweredShortClassName = strtolower($classReflection->getNativeReflection()->getShortName());

        foreach ($this->forbiddenSuffixes as $forbiddenSuffix) {
            if (str_ends_with($loweredShortClassName, $forbiddenSuffix['lowered'])) {
                return [
                    RuleErrorBuilder::message(sprintf(
                        "Class '%s' must not end with '%s' suffix.",
                        $className,
                        $forbiddenSuffix['original'],
                    ))->identifier($this->identifier)->build(),
                ];
            }
        }

        return [];
    }
}
