<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Deprecated;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use ReflectionMethod;
use ReflectionProperty;

use function in_array;

/** @implements Rule<MethodCall> */
final readonly class NoSetAccessibleRule implements Rule
{
    private const array REFLECTION_CLASSES = [
        ReflectionMethod::class,
        ReflectionProperty::class,
    ];

    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @param MethodCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->toLowerString() !== 'setaccessible') {
            return [];
        }

        $callerType = $scope->getType($node->var);

        $classNames = $callerType->getObjectClassNames();

        foreach ($classNames as $className) {
            if (! in_array($className, self::REFLECTION_CLASSES, true)) {
                continue;
            }

            return [
                RuleErrorBuilder::message(
                    'Call to setAccessible() is not allowed. It is a no-op since PHP 8.1. Remove the call.',
                )->identifier('bluenostrum.deprecated.setAccessible')->build(),
            ];
        }

        return [];
    }
}
