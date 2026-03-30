<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

use function array_any;
use function in_array;
use function preg_match;
use function sprintf;

/** @implements Rule<MethodCall> */
final readonly class TransactionBoundaryRule implements Rule
{
    private const array FORBIDDEN_METHODS = [
        'beginTransaction',
        'commit',
        'rollback',
        'flush',
    ];

    /**
     * @param list<non-empty-string> $patterns        Namespace patterns to check
     * @param list<non-empty-string> $excludePatterns Namespace patterns to exclude
     */
    public function __construct(
        private array $patterns,
        private array $excludePatterns = [],
    ) {
    }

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

        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();

        if (! in_array($methodName, self::FORBIDDEN_METHODS, true)) {
            return [];
        }

        $callerType = $scope->getType($node->var);

        $isEntityManager = new ObjectType(EntityManagerInterface::class)
            ->isSuperTypeOf($callerType)
            ->yes();

        $isConnection = new ObjectType(Connection::class)
            ->isSuperTypeOf($callerType)
            ->yes();

        if (! $isEntityManager && ! $isConnection) {
            return [];
        }

        $objectType = $isEntityManager ? 'EntityManagerInterface' : 'Connection';

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Direct call to %s->%s() is not allowed in %s. '
                    . 'Transaction management should be handled by TransactionMiddleware.',
                    $objectType,
                    $methodName,
                    $className,
                ),
            )->identifier('bluenostrum.transaction.manualManagement')->build(),
        ];
    }
}
