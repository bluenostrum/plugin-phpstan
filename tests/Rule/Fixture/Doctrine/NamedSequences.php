<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Rule\Fixture\Doctrine;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\SequenceGenerator;

final class NamedSequences
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'SEQUENCE')]
    #[ORM\SequenceGenerator(sequenceName: 'order_id_seq', allocationSize: 1)]
    public int $named = 0;

    #[ORM\GeneratedValue('SEQUENCE')]
    #[SequenceGenerator('invoice_id_seq')]
    public int $positional = 0;

    // The platform picks the strategy: AUTO is left to it.
    #[ORM\GeneratedValue]
    public int $default = 0;

    #[ORM\GeneratedValue(strategy: 'AUTO')]
    public int $auto = 0;

    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    public int $identity = 0;

    #[ORM\Column]
    public int $plain = 0;

    public string $untouched = '';
}
