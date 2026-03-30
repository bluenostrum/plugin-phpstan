<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use bluenostrum\Core\Cqrs\Message;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/** @implements Rule<InClassNode> */
final readonly class MessageRule implements Rule
{
    /** @var Rule<InClassNode> */
    private Rule $compositeRule;

    public function __construct()
    {
        $this->compositeRule = new InterfaceConstraintRule(
            new CompositeRule([
                new FinalClassRule('bluenostrum.message.final'),
                new ReadonlyClassRule('bluenostrum.message.readonly'),
                new PrivatePropertyRule('bluenostrum.message.private'),
                new ForbiddenSuffixRule(['Command', 'Query', 'Message'], 'bluenostrum.message.suffix'),
            ]),
            Message::class,
        );
    }

    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode               $node
     * @param Scope&NodeCallbackInvoker $scope
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->compositeRule->processNode($node, $scope);
    }
}
