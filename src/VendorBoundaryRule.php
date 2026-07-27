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

use function array_key_exists;
use function implode;
use function in_array;
use function sprintf;
use function str_contains;
use function str_starts_with;

/**
 * Enforces which vendor namespaces each module of a modular monolith may import.
 *
 * A module (the first namespace segment under $rootNamespace) may import code
 * outside $rootNamespace only when it matches an allowed vendor prefix; prefixes
 * match whole namespace segments. Imports from the global namespace and from
 * $rootNamespace itself are ignored (the latter is ModuleBoundaryRule's concern),
 * as are modules absent from $allowedVendors. Code in a dev namespace (any
 * segment equal to $devSegment) additionally gets $alwaysAllowedInDev and the
 * module's $allowedDevVendors, so test-only vendors never become available to
 * production code. Known-debt imports are whitelisted per module by
 * fully-qualified name via $exemptImports.
 *
 * The rule inspects `use` imports, which is complete when the consumer's coding
 * standard forbids inline fully-qualified references and group use (e.g.
 * SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly + DisallowGroupUse):
 * every vendor dependency then surfaces as a plain `use` import.
 *
 * Not auto-registered — wire it in the consumer's phpstan.neon with the vendor
 * matrix as arguments.
 *
 * @implements Rule<UseItem>
 */
final readonly class VendorBoundaryRule implements Rule
{
    private ModuleResolver $moduleResolver;

    /**
     * @param non-empty-string                                $rootNamespace      e.g. 'App'
     * @param array<non-empty-string, list<non-empty-string>> $allowedVendors     module => vendor prefixes
     * @param list<non-empty-string>                          $alwaysAllowed      allowed in every module
     * @param list<non-empty-string>                          $alwaysAllowedInDev allowed in dev namespaces
     * @param array<non-empty-string, list<non-empty-string>> $allowedDevVendors  module => dev prefixes
     * @param array<non-empty-string, list<non-empty-string>> $exemptImports      module => known-debt FQCNs
     * @param non-empty-string                                $devSegment         segment marking dev code
     */
    public function __construct(
        string $rootNamespace,
        private array $allowedVendors,
        private array $alwaysAllowed = [],
        private array $alwaysAllowedInDev = [],
        private array $allowedDevVendors = [],
        private array $exemptImports = [],
        private string $devSegment = 'Tests',
    ) {
        $this->moduleResolver = new ModuleResolver(rootNamespace: $rootNamespace);
    }

    #[Override]
    public function getNodeType(): string
    {
        return UseItem::class;
    }

    /**
     * @param UseItem $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $currentNamespace = $scope->getNamespace();

        if ($currentNamespace === null) {
            return [];
        }

        $currentModule = $this->moduleResolver->moduleOf($currentNamespace);

        if ($currentModule === null) {
            return [];
        }

        if (! array_key_exists($currentModule, $this->allowedVendors)) {
            return [];
        }

        $importedName = $node->name->toString();

        if ($this->moduleResolver->isWithinRoot($importedName)) {
            return [];
        }

        if (! str_contains($importedName, '\\')) {
            return [];
        }

        if (in_array($importedName, $this->exemptImports[$currentModule] ?? [], true)) {
            return [];
        }

        $allowedPrefixes = [...$this->alwaysAllowed, ...$this->allowedVendors[$currentModule]];

        if ($this->isDevNamespace($currentNamespace)) {
            $devVendors = $this->allowedDevVendors[$currentModule] ?? [];

            $allowedPrefixes = [
                ...$allowedPrefixes,
                ...$this->alwaysAllowedInDev,
                ...$devVendors,
            ];
        }

        foreach ($allowedPrefixes as $allowedPrefix) {
            if ($this->matchesPrefix($importedName, $allowedPrefix)) {
                return [];
            }
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Module %s must not import %s. Allowed vendor prefixes: %s.',
                $currentModule,
                $importedName,
                $this->describeAllowed($allowedPrefixes),
            ))->identifier('bluenostrum.module.forbiddenVendor')->build(),
        ];
    }

    /** @param list<non-empty-string> $allowedPrefixes */
    private function describeAllowed(array $allowedPrefixes): string
    {
        if ($allowedPrefixes === []) {
            return 'none';
        }

        return implode(', ', $allowedPrefixes);
    }

    private function matchesPrefix(string $importedName, string $allowedPrefix): bool
    {
        if ($importedName === $allowedPrefix) {
            return true;
        }

        return str_starts_with($importedName, $allowedPrefix . '\\');
    }

    private function isDevNamespace(string $namespace): bool
    {
        // Only segments below the root count: the root itself may contain the
        // dev segment (e.g. a test harness namespace) without making every
        // governed module dev code.
        return in_array(
            $this->devSegment,
            $this->moduleResolver->segmentsBelowRoot($namespace),
            true,
        );
    }
}
