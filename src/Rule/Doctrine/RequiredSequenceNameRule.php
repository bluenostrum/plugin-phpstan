<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Doctrine;

use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\SequenceGenerator;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;

use function array_any;
use function sprintf;
use function strtolower;
use function strtoupper;

/**
 * Requires every Doctrine ORM sequence to carry an explicit name.
 *
 * `#[GeneratedValue(strategy: 'SEQUENCE')]` without a #[SequenceGenerator], or
 * with one that names no sequence, gets a sequence called
 * `<table>_<column>_seq` derived from the mapping. That name shifts whenever
 * the table or the column is renamed, and the sequence is then recreated empty
 * beside the old one. A #[SequenceGenerator] anywhere must name its sequence
 * too. The name is the `sequenceName:` named argument or the first positional
 * one, and must resolve to constant strings none of which is blank; a value
 * PHPStan cannot resolve is accepted.
 *
 * Only the `SEQUENCE` strategy is checked, read as the `strategy:` named
 * argument or the first positional one, and matched case-insensitively: `AUTO`
 * (the default) picks its strategy from the platform and is left to it.
 *
 * Attribute names are compared case-insensitively on their resolved class
 * name, so aliased imports (`#[ORM\SequenceGenerator]`) are matched. The
 * comparison is on names, not reflection, so the rule works without Doctrine
 * ORM installed.
 *
 * @implements Rule<ClassPropertyNode>
 */
final readonly class RequiredSequenceNameRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.doctrine.sequenceName';

    private const string REASON = 'Doctrine otherwise derives the sequence name from the table and the column,'
        . ' which a rename of either changes silently.';

    private AttributeReader $attributeReader;

    private NonBlankName $nonBlankName;

    public function __construct()
    {
        $this->attributeReader = new AttributeReader();

        $this->nonBlankName = new NonBlankName();
    }

    private function error(Attribute $attribute, string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message . ' ' . self::REASON)
            ->identifier(self::IDENTIFIER)
            ->line($attribute->getStartLine())
            ->build();
    }

    #[Override]
    public function getNodeType(): string
    {
        return ClassPropertyNode::class;
    }

    private function isSequence(Attribute $generatedValue, Scope $scope): bool
    {
        $strategy = $this->attributeReader->argument($generatedValue->args, 'strategy', 0);

        if (! $strategy instanceof Arg) {
            return false;
        }

        return array_any(
            $scope->getType($strategy->value)->getConstantStrings(),
            static fn (ConstantStringType $string): bool => strtoupper($string->getValue()) === 'SEQUENCE',
        );
    }

    /**
     * @param ClassPropertyNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $attributes = $this->attributeReader->byClass($node->getAttrGroups(), $scope);

        $property = '$' . $node->getName();

        $generator = $attributes[strtolower(SequenceGenerator::class)][0] ?? null;

        if ($generator instanceof Attribute) {
            $name = $this->attributeReader->argument($generator->args, 'sequenceName', 0);

            if ($name instanceof Arg && $this->nonBlankName->isSatisfiedBy($scope->getType($name->value))) {
                return [];
            }

            return [
                $this->error($generator, sprintf(
                    '#[SequenceGenerator] on %s must declare a non-empty sequenceName;',
                    $property,
                )),
            ];
        }

        $generatedValue = $attributes[strtolower(GeneratedValue::class)][0] ?? null;

        if (! $generatedValue instanceof Attribute || ! $this->isSequence($generatedValue, $scope)) {
            return [];
        }

        return [
            $this->error($generatedValue, sprintf(
                '#[GeneratedValue] with the SEQUENCE strategy on %s must be paired with a #[SequenceGenerator]'
                . ' declaring a non-empty sequenceName;',
                $property,
            )),
        ];
    }
}
