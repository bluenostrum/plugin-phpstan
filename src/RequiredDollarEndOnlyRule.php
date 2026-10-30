<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassConst;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Webmozart\Assert\Assert;

use function array_merge;
use function in_array;
use function ltrim;
use function rtrim;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function strlen;
use function strpbrk;
use function strrpos;
use function substr;

/**
 * Requires the D modifier on regular expressions that end in `$`.
 *
 * Without D, PCRE lets a final `$` match before a trailing newline, so
 * `/^\d+$/` accepts "123\n" and the newline reaches whatever trusted the
 * match. D anchors `$` at the very end of the subject, as `\z` does.
 *
 * Checks the patterns passed to preg_match(), preg_match_all() and
 * preg_grep(), to Webmozart Assert::regex() and its nullOr/all variants
 * (subclasses included), and the values of class constants named `PATTERN`
 * or ending in `_PATTERN`. Only patterns PHPStan resolves to constant strings
 * are read; a call site passing a `PATTERN` constant is left to the
 * constant's declaration so the pattern is reported once. A final `\$` is a
 * literal dollar and passes, as does a pattern with the m modifier, where D
 * is ignored and `$` matches at every line end by design.
 *
 * @implements Rule<Node>
 */
final readonly class RequiredDollarEndOnlyRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.regex.dollarEndOnly';

    private const array MATCH_FUNCTIONS = ['preg_match', 'preg_match_all', 'preg_grep'];

    private const array ASSERT_METHODS = ['regex', 'nullorregex', 'allregex', 'allnullorregex'];

    private const int ASSERT_PATTERN_POSITION = 1;

    private const array BRACKET_DELIMITERS = ['(' => ')', '[' => ']', '{' => '}', '<' => '>'];

    /**
     * @param array<Arg> $args
     *
     * @return list<IdentifierRuleError>
     */
    private function checkArgument(array $args, int $position, int $line, Scope $scope): array
    {
        $pattern = $this->patternArgument($args, $position);

        if (
            ! $pattern instanceof Expr
            || ($pattern instanceof ClassConstFetch && $pattern->name instanceof Identifier
                && $this->isPatternConstant($pattern->name))
        ) {
            return [];
        }

        return $this->checkExpression($pattern, $line, $scope);
    }

    /** @return list<IdentifierRuleError> */
    private function checkAssertCall(StaticCall $staticCall, Scope $scope): array
    {
        if (
            ! $staticCall->class instanceof Name
            || ! $staticCall->name instanceof Identifier
            || ! in_array($staticCall->name->toLowerString(), self::ASSERT_METHODS, true)
        ) {
            return [];
        }

        $objectType = new ObjectType($scope->resolveName($staticCall->class));

        if (! new ObjectType(Assert::class)->isSuperTypeOf($objectType)->yes()) {
            return [];
        }

        return $this->checkArgument(
            $staticCall->getArgs(),
            self::ASSERT_PATTERN_POSITION,
            $staticCall->getStartLine(),
            $scope,
        );
    }

    /** @return list<IdentifierRuleError> */
    private function checkConstants(ClassConst $classConst, Scope $scope): array
    {
        $errors = [];

        foreach ($classConst->consts as $const) {
            if (! $this->isPatternConstant($const->name)) {
                continue;
            }

            $errors = array_merge($errors, $this->checkExpression($const->value, $const->getStartLine(), $scope));
        }

        return $errors;
    }

    /** @return list<IdentifierRuleError> */
    private function checkExpression(Expr $expr, int $line, Scope $scope): array
    {
        $errors = [];

        foreach ($scope->getType($expr)->getConstantStrings() as $constantStringType) {
            $pattern = $constantStringType->getValue();

            if (! $this->endsInBareDollar($pattern)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Regex "%s" ends in $ without the D modifier, so it also matches before a trailing newline.'
                . ' Add the D modifier or anchor with \z.',
                $pattern,
            ))->identifier(self::IDENTIFIER)->line($line)->build();
        }

        return $errors;
    }

    /** @return list<IdentifierRuleError> */
    private function checkFunctionCall(FuncCall $funcCall, Scope $scope): array
    {
        if (
            ! $funcCall->name instanceof Name
            || ! in_array($funcCall->name->toLowerString(), self::MATCH_FUNCTIONS, true)
        ) {
            return [];
        }

        return $this->checkArgument($funcCall->getArgs(), 0, $funcCall->getStartLine(), $scope);
    }

    private function endsInBareDollar(string $pattern): bool
    {
        $pattern = ltrim($pattern);

        if ($pattern === '') {
            return false;
        }

        $closing = self::BRACKET_DELIMITERS[$pattern[0]] ?? $pattern[0];
        $end     = strrpos($pattern, $closing);

        if ($end === false || $end === 0) {
            return false;
        }

        $modifiers = substr($pattern, $end + 1);

        if (strpbrk($modifiers, 'Dm') !== false) {
            return false;
        }

        $body = substr($pattern, 1, $end - 1);

        if (str_contains($modifiers, 'x')) {
            $body = rtrim($body);
        }

        if (! str_ends_with($body, '$')) {
            return false;
        }

        $beforeDollar = substr($body, 0, -1);
        $backslashes  = strlen($beforeDollar) - strlen(rtrim($beforeDollar, '\\'));

        return $backslashes % 2 === 0;
    }

    #[Override]
    public function getNodeType(): string
    {
        return Node::class;
    }

    private function isPatternConstant(Identifier $identifier): bool
    {
        $constantName = $identifier->toString();

        return $constantName === 'PATTERN' || str_ends_with($constantName, '_PATTERN');
    }

    /** @param array<Arg> $args */
    private function patternArgument(array $args, int $position): Expr|null
    {
        foreach ($args as $index => $arg) {
            if ($arg->name instanceof Identifier) {
                if ($arg->name->toString() === 'pattern') {
                    return $arg->value;
                }

                continue;
            }

            if ($index === $position && ! $arg->unpack) {
                return $arg->value;
            }
        }

        return null;
    }

    /** @return list<IdentifierRuleError> */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return match (true) {
            $node instanceof FuncCall => $this->checkFunctionCall($node, $scope),
            $node instanceof StaticCall => $this->checkAssertCall($node, $scope),
            $node instanceof ClassConst => $this->checkConstants($node, $scope),
            default => [],
        };
    }
}
