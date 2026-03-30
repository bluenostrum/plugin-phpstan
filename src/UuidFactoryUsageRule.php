<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Ramsey\Uuid\Uuid;

use function array_any;
use function preg_match;
use function sprintf;
use function str_starts_with;

/** @implements Rule<StaticCall> */
final readonly class UuidFactoryUsageRule implements Rule
{
    /**
     * @param list<non-empty-string> $patterns        Namespace patterns to check
     * @param list<non-empty-string> $excludePatterns Namespace patterns to exclude
     */
    public function __construct(
        private array $patterns,
        private array $excludePatterns,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @param StaticCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $className = $classReflection->getName();

        foreach ($this->excludePatterns as $excludePattern) {
            if (preg_match($excludePattern, $className) === 1) {
                return [];
            }
        }

        $shouldCheck = array_any(
            $this->patterns,
            static fn (string $pattern): bool => preg_match($pattern, $className) === 1,
        );

        if (! $shouldCheck) {
            return [];
        }

        if (! $node->class instanceof Name) {
            return [];
        }

        $calledClass = $node->class->toString();
        if ($calledClass !== Uuid::class) {
            return [];
        }

        $methodName = $node->name instanceof Identifier
            ? $node->name->toString()
            : '';

        if (! str_starts_with($methodName, 'uuid')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Direct call to Uuid::%s() is not allowed in %s. '
                    . 'Use dependency injection of bluenostrum\Core\Uuid\UuidFactory instead.',
                    $methodName,
                    $className,
                ),
            )->identifier('bluenostrum.uuid.directInstantiation')->build(),
        ];
    }
}
