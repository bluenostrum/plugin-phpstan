<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sql;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\QueryBuilder;

final class BoundStatements
{
    private const string TABLE = 'orders';

    public function bound(Connection $connection, string $id): mixed
    {
        return $connection->executeQuery('SELECT * FROM orders WHERE id = :id', ['id' => $id]);
    }

    public function constants(Connection $connection): mixed
    {
        return $connection->executeQuery('SELECT * FROM ' . self::TABLE);
    }

    // Both branches are constants, so the statement is one of two fixed texts.
    public function choice(Connection $connection, bool $descending): mixed
    {
        return $connection->executeQuery('SELECT * FROM orders ORDER BY id ' . ($descending ? 'DESC' : 'ASC'));
    }

    // A statement built in a variable first is not followed.
    public function variable(Connection $connection, string $sql): mixed
    {
        return $connection->executeQuery($sql);
    }

    public function notADatabase(object $http, string $id): mixed
    {
        return $http->query('page=' . $id);
    }

    public function unknownReceiver(mixed $thing, string $id): mixed
    {
        return $thing->query('SELECT ' . $id);
    }

    public function firstClassCallable(Connection $connection): Closure
    {
        return $connection->executeQuery(...);
    }

    public function dynamicMethod(Connection $connection, string $method, string $id): mixed
    {
        return $connection->$method('SELECT ' . $id);
    }

    public function otherMethod(Connection $connection, string $id): string
    {
        return $connection->quote('x' . $id);
    }

    public function dynamicFunction(Connection $connection, callable $format, string $id): mixed
    {
        return $connection->executeQuery($format('SELECT ' . $id));
    }

    public function noArguments(Connection $connection): mixed
    {
        return $connection->prepare();
    }

    public function expression(QueryBuilder $builder): QueryBuilder
    {
        return $builder->where($builder->expr()->eq('o.id', ':id'));
    }
}
