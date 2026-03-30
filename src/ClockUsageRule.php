<?php

declare(strict_types=1);

namespace bluenostrum\PhpStan\Rule;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTime;
use DateTimeImmutable;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_any;
use function in_array;
use function preg_match;
use function sprintf;
use function str_contains;

/** @implements Rule<Node> */
final readonly class ClockUsageRule implements Rule
{
    private const array FORBIDDEN_CLASSES = [
        DateTime::class,
        DateTimeImmutable::class,
        Carbon::class,
        CarbonImmutable::class,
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
        return Node::class;
    }

    /** @return list<IdentifierRuleError> */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node instanceof New_ && ! $node instanceof StaticCall) {
            return [];
        }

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

        if ($node instanceof New_) {
            return $this->checkNewInstantiation($node, $className);
        }

        return $this->checkStaticCall($node, $className);
    }

    /** @return list<IdentifierRuleError> */
    private function checkNewInstantiation(New_ $new, string $className): array
    {
        if (! $new->class instanceof Name) {
            return [];
        }

        $instantiatedClass = $new->class->toString();

        if (! in_array($instantiatedClass, self::FORBIDDEN_CLASSES, true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Direct instantiation of %s is not allowed in %s. '
                    . 'Use bluenostrum\Core\Clock\Clock or Psr\Clock\ClockInterface instead.',
                    $instantiatedClass,
                    $className,
                ),
            )->identifier('bluenostrum.clock.directInstantiation')->build(),
        ];
    }

    /** @return list<IdentifierRuleError> */
    private function checkStaticCall(StaticCall $staticCall, string $className): array
    {
        if (! $staticCall->class instanceof Name) {
            return [];
        }

        $calledClass = $staticCall->class->toString();

        if (! in_array($calledClass, self::FORBIDDEN_CLASSES, true)) {
            return [];
        }

        $methodName = $staticCall->name instanceof Identifier
            ? $staticCall->name->toString()
            : '';

        // Allow createFromFormat in EventHandlers for event deserialization
        if ($methodName === 'createFromFormat' && str_contains($className, '\\EventHandler\\')) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                sprintf(
                    'Static call to %s::%s() is not allowed in %s. '
                    . 'Use bluenostrum\Core\Clock\Clock or Psr\Clock\ClockInterface instead.',
                    $calledClass,
                    $methodName,
                    $className,
                ),
            )->identifier('bluenostrum.clock.staticCall')->build(),
        ];
    }
}
