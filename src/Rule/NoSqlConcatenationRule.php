<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder as DbalQueryBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder as OrmQueryBuilder;
use mysqli;
use Override;
use PDO;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

use function array_any;
use function in_array;
use function sprintf;

/**
 * Forbids handing a built string to a method that runs SQL or DQL.
 *
 * `$connection->executeQuery('... WHERE id = ' . $id)` puts a value into the
 * statement text, so a value an attacker controls becomes SQL: injection. Keep
 * the text constant and bind the values as parameters (`:id`, `?`), which the
 * driver sends apart from the statement.
 *
 * The first argument of the query methods of Doctrine DBAL's `Connection` and
 * query builder, the ORM's `EntityManagerInterface` and `QueryBuilder`, `PDO`
 * and `mysqli` is checked, on a receiver PHPStan knows to be one of them. It is
 * reported when the expression is a concatenation, an interpolated string or
 * a `sprintf()`/`vsprintf()` call, and PHPStan cannot resolve it to constant
 * strings: `'SELECT ... FROM ' . self::TABLE` and a choice between two
 * constants are fine. A string built in a variable first is not followed, nor
 * is one assembled by a helper.
 *
 * @implements Rule<MethodCall>
 */
final readonly class NoSqlConcatenationRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.sql.concatenation';

    private const array RECEIVERS = [
        Connection::class,
        DbalQueryBuilder::class,
        EntityManagerInterface::class,
        OrmQueryBuilder::class,
        PDO::class,
        mysqli::class,
    ];

    /** Lowercased names of the methods taking the statement text as their first argument. */
    private const array METHODS = [
        'andhaving',
        'andwhere',
        'createnativequery',
        'createquery',
        'exec',
        'executequery',
        'executestatement',
        'fetchallassociative',
        'fetchallkeyvalue',
        'fetchallnumeric',
        'fetchassociative',
        'fetchfirstcolumn',
        'fetchnumeric',
        'fetchone',
        'having',
        'iterateassociative',
        'iteratecolumn',
        'iteratekeyvalue',
        'iteratenumeric',
        'orhaving',
        'orwhere',
        'prepare',
        'query',
        'where',
    ];

    private const array FORMATTERS = ['sprintf', 'vsprintf'];

    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    private function isBuilt(Expr $expression, Scope $scope): bool
    {
        if ($scope->getType($expression)->getConstantStrings() !== []) {
            return false;
        }

        return match (true) {
            $expression instanceof Concat, $expression instanceof InterpolatedString => true,
            $expression instanceof FuncCall => $expression->name instanceof Name
                && in_array($expression->name->toLowerString(), self::FORMATTERS, true),
            default => false,
        };
    }

    private function isQueryReceiver(Expr $receiver, Scope $scope): bool
    {
        $type = $scope->getType($receiver);

        return array_any(
            self::RECEIVERS,
            static fn (string $class): bool => new ObjectType($class)->isSuperTypeOf($type)->yes(),
        );
    }

    /**
     * @param MethodCall $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return [];
        }

        if (! in_array($node->name->toLowerString(), self::METHODS, true)) {
            return [];
        }

        $statement = $node->getArgs()[0] ?? null;

        if ($statement === null || ! $this->isBuilt($statement->value, $scope)) {
            return [];
        }

        if (! $this->isQueryReceiver($node->var, $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'The statement given to %s() is built by concatenation, interpolation or sprintf().'
                . ' Keep it constant and bind the values as parameters instead.',
                $node->name->toString(),
            ))->identifier(self::IDENTIFIER)->build(),
        ];
    }
}
