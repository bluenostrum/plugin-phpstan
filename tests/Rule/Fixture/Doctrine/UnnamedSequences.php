<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\SequenceGenerator;

final class UnnamedSequences
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    public int $implicit = 0;

    #[ORM\GeneratedValue('sequence')]
    public int $miscased = 0;

    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator]
    public int $bare = 0;

    #[GeneratedValue(strategy: 'SEQUENCE')]
    #[SequenceGenerator(sequenceName: '')]
    public int $blank = 0;

    #[SequenceGenerator(allocationSize: 10)]
    public int $generatorOnly = 0;
}
