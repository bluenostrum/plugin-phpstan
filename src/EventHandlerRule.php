<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use bluenostrum\Core\Cqrs\Handler\EventHandler;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/** @implements Rule<InClassNode> */
final readonly class EventHandlerRule implements Rule
{
    /** @var Rule<InClassNode> */
    private Rule $compositeRule;

    public function __construct()
    {
        $this->compositeRule = new InterfaceConstraintRule(
            new CompositeRule([
                new FinalClassRule('bluenostrum.eventhandler.final'),
                new ReadonlyClassRule('bluenostrum.eventhandler.readonly'),
                new PrivatePropertyRule('bluenostrum.eventhandler.private'),
                new ForbiddenSuffixRule(['EventHandler'], 'bluenostrum.eventhandler.suffix'),
            ]),
            EventHandler::class,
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
