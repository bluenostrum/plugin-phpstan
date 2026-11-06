<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Sql;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use PDO;

final class BuiltStatements
{
    public function __construct(
        private Connection $connection,
        private EntityManagerInterface $entityManager,
        private PDO $pdo,
    ) {
    }

    public function concatenation(string $id): mixed
    {
        return $this->connection->executeQuery('SELECT * FROM orders WHERE id = ' . $id);
    }

    public function interpolation(string $id): mixed
    {
        return $this->entityManager->createQuery("SELECT o FROM Order o WHERE o.id = $id");
    }

    public function formatted(string $id): mixed
    {
        return $this->pdo->query(sprintf('SELECT * FROM orders WHERE id = %s', $id));
    }

    public function builder(QueryBuilder $builder, string $status): QueryBuilder
    {
        return $builder->where('o.status = \'' . $status . '\'');
    }

    public function miscased(string $id): mixed
    {
        return $this->connection->FETCHONE('SELECT total FROM orders WHERE id = ' . $id);
    }
}
