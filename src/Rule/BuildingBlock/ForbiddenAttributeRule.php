<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/** @implements Rule<Attribute> */
final readonly class ForbiddenAttributeRule implements Rule
{
    /**
     * @param class-string     $attributeClass
     * @param non-empty-string $identifier
     * @param non-empty-string $message
     */
    public function __construct(
        private string $attributeClass,
        private string $identifier,
        private string $message,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return Attribute::class;
    }

    /**
     * @param Attribute $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name->toString() !== $this->attributeClass) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Usage of #[%s] is forbidden. %s',
                $node->name->getLast(),
                $this->message,
            ))->identifier($this->identifier)->build(),
        ];
    }
}
