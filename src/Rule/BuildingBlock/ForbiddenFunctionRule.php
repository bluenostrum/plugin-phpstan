<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\BuildingBlock;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function sprintf;

/** @implements Rule<FuncCall> */
final readonly class ForbiddenFunctionRule implements Rule
{
    private InterfaceExemption $exemption;

    /**
     * @param list<lowercase-string&non-empty-string> $functions
     * @param non-empty-string                        $identifier
     * @param non-empty-string                        $message          sprintf format given the lowercased name
     * @param list<non-empty-string>                  $exemptInterfaces classes implementing one may call them
     */
    public function __construct(
        private array $functions,
        private string $identifier,
        private string $message,
        array $exemptInterfaces = [],
    ) {
        $this->exemption = new InterfaceExemption($exemptInterfaces);
    }

    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    /**
     * @param FuncCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        $functionName = $node->name->toLowerString();

        if (! in_array($functionName, $this->functions, true) || $this->exemption->exempts($scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf($this->message, $functionName))
                ->identifier($this->identifier)
                ->build(),
        ];
    }
}
