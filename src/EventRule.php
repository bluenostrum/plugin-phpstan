<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use bluenostrum\Core\Event\Event;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\NodeCallbackInvoker;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/** @implements Rule<InClassNode> */
final readonly class EventRule implements Rule
{
    /** @var Rule<InClassNode> */
    private Rule $compositeRule;

    public function __construct()
    {
        $this->compositeRule = new InterfaceConstraintRule(
            new CompositeRule([
                new FinalClassRule('bluenostrum.event.final'),
                new ReadonlyClassRule('bluenostrum.event.readonly'),
                new PrivatePropertyRule('bluenostrum.event.private'),
                new ForbiddenSuffixRule(['Event'], 'bluenostrum.event.suffix'),
            ]),
            Event::class,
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
