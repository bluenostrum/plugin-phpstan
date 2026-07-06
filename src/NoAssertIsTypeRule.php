<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;

use function count;
use function in_array;

/** @implements Rule<FuncCall> */
final readonly class NoAssertIsTypeRule implements Rule
{
    private const array TARGET_FUNCTIONS = [
        'is_numeric',
        'is_string',
        'is_int',
        'is_array',
    ];

    private NamespacePatternMatcher $namespacePatternMatcher;

    /**
     * @param list<non-empty-string> $patterns        Namespace patterns to check
     * @param list<non-empty-string> $excludePatterns Namespace patterns to exclude
     */
    public function __construct(
        array $patterns,
        array $excludePatterns = [],
    ) {
        $this->namespacePatternMatcher = new NamespacePatternMatcher(
            patterns: $patterns,
            excludePatterns: $excludePatterns,
        );
    }

    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    private function isInScope(Scope $scope): bool
    {
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return false;
        }

        return $this->namespacePatternMatcher->matches($classReflection->getName());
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

        if ($node->name->toLowerString() !== 'assert') {
            return [];
        }

        if (! $this->isInScope($scope)) {
            return [];
        }

        $args = $node->getArgs();
        if (count($args) === 0) {
            return [];
        }

        $firstArg = $args[0]->value;
        if (! $firstArg instanceof FuncCall) {
            return [];
        }

        if (! $firstArg->name instanceof Name) {
            return [];
        }

        $innerFunctionName = $firstArg->name->toLowerString();
        if (! in_array($innerFunctionName, self::TARGET_FUNCTIONS, true)) {
            return [];
        }

        $innerArgs = $firstArg->getArgs();
        if ($innerArgs === []) {
            return [];
        }

        $checkedExprType = $scope->getType($innerArgs[0]->value);
        if (! $checkedExprType instanceof MixedType) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Use Webmozart Assert:: (e.g. Assert::numeric/string/integer)'
                . ' instead of assert(is_*()) on mixed-typed values'
                . ' — assert() may be disabled in production.',
            )->identifier('bluenostrum.assert.isTypeOnMixed')->build(),
        ];
    }
}
