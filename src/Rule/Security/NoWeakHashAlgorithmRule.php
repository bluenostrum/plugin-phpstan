<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Security;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function sprintf;
use function strtolower;

/**
 * Forbids a weak algorithm name handed to the `hash` family.
 *
 * `md5()` and `sha1()` are reported by `bluenostrum.function.weakHash`, but
 * `hash('md5', $data)` computes the same digest and slipped through. The
 * algorithm is read as the first positional argument or as `algo:`, and each
 * weak constant string it can hold is reported; a value PHPStan cannot resolve
 * to constant strings is left alone. The algorithm names are compared
 * case-insensitively, as PHP does.
 *
 * @implements Rule<FuncCall>
 */
final readonly class NoWeakHashAlgorithmRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.security.weakHashAlgorithm';

    /** Every one takes the algorithm as its first parameter, `$algo`. */
    private const array FUNCTIONS = ['hash', 'hash_file', 'hash_hmac', 'hash_hmac_file', 'hash_init', 'hash_pbkdf2'];

    private const array WEAK_ALGORITHMS = ['md2', 'md4', 'md5', 'sha1', 'crc32', 'crc32b', 'crc32c', 'adler32'];

    private function algorithm(FuncCall $call): Arg|null
    {
        foreach ($call->getArgs() as $index => $arg) {
            $matches = $arg->name instanceof Identifier
                ? $arg->name->toString() === 'algo'
                : $index === 0;

            if ($matches) {
                return $arg;
            }
        }

        return null;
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
        if (! $node->name instanceof Name || $node->isFirstClassCallable()) {
            return [];
        }

        $function = $node->name->toLowerString();

        if (! in_array($function, self::FUNCTIONS, true)) {
            return [];
        }

        $algorithm = $this->algorithm($node);

        if (! $algorithm instanceof Arg) {
            return [];
        }

        $errors = [];

        foreach ($scope->getType($algorithm->value)->getConstantStrings() as $constantString) {
            $name = strtolower($constantString->getValue());

            if (! in_array($name, self::WEAK_ALGORITHMS, true)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'The %s algorithm of %s() is not allowed. Use sha256 or stronger, or password_hash() for passwords.',
                $name,
                $function,
            ))->identifier(self::IDENTIFIER)->line($algorithm->getStartLine())->build();
        }

        return $errors;
    }
}
