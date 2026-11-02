<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\FileNode;

/**
 * Collects one entry per analysed file. PHPStan runs the rules on CollectedDataNode only when
 * something was collected, so this is what makes NoWeakenedConfigurationRule run once per analysis.
 *
 * @implements Collector<FileNode, true>
 */
final readonly class AnalysedFileCollector implements Collector
{
    #[Override]
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /** @param FileNode $node */
    #[Override]
    public function processNode(Node $node, Scope $scope): true
    {
        return true;
    }
}
