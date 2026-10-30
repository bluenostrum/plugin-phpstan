<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PhpParser\Node\UseItem;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function explode;
use function in_array;
use function sprintf;

/**
 * Production code never imports test code. Test code is any name with a
 * `Tests` namespace segment, the namespace php-pds/skeleton's tests/ maps to;
 * code in such a namespace may import anything.
 *
 * The rule inspects `use` imports, which is complete when the coding standard
 * forbids inline fully-qualified references and group use.
 *
 * @implements Rule<UseItem>
 */
final readonly class NoTestImportRule implements Rule
{
    private const string TEST_SEGMENT = 'Tests';

    #[Override]
    public function getNodeType(): string
    {
        return UseItem::class;
    }

    private function isTestCode(string $name): bool
    {
        return in_array(self::TEST_SEGMENT, explode('\\', $name), true);
    }

    /**
     * @param UseItem $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($this->isTestCode($scope->getNamespace() ?? '')) {
            return [];
        }

        $importedName = $node->name->toString();

        if (! $this->isTestCode($importedName)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Production code must not import test code (imports %s).',
                $importedName,
            ))->identifier('bluenostrum.test.importedFromProduction')->build(),
        ];
    }
}
