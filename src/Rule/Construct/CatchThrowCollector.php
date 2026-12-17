<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule\Construct;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;

/**
 * Collects the throws that run as part of a catch block's statements:
 * closures, functions and classes run elsewhere, and a nested catch is
 * visited on its own.
 */
final class CatchThrowCollector extends NodeVisitorAbstract
{
    /** @var list<Throw_> */
    private array $throws = [];

    #[Override]
    public function enterNode(Node $node): int|null
    {
        if ($node instanceof FunctionLike || $node instanceof ClassLike || $node instanceof Catch_) {
            return NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }

        if ($node instanceof Throw_) {
            $this->throws[] = $node;
        }

        return null;
    }

    /** @return list<Throw_> */
    public function throws(): array
    {
        return $this->throws;
    }
}
