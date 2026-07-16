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
use function str_starts_with;
use function strlen;
use function strpos;
use function substr;

/**
 * Enforces a module dependency graph within a modular monolith.
 *
 * A module (the first namespace segment under $rootNamespace) may import another
 * module's code only along an allowed edge. Imports of code outside $rootNamespace
 * (framework/vendor), of non-governed modules (any module absent from
 * $allowedDependencies), and within the same module are unrestricted. Known-debt
 * imports are whitelisted per module by fully-qualified name via $exemptImports.
 *
 * The rule inspects `use` imports, which is complete when the consumer's coding
 * standard forbids inline fully-qualified references and group use (e.g.
 * SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly + DisallowGroupUse):
 * every cross-module class dependency then surfaces as a plain `use` import.
 *
 * Not auto-registered — wire it in the consumer's phpstan.neon with the module
 * graph as arguments.
 *
 * @implements Rule<UseItem>
 */
final readonly class ModuleBoundaryRule implements Rule
{
    /**
     * @param non-empty-string                                $rootNamespace       e.g. 'App'
     * @param array<non-empty-string, list<non-empty-string>> $allowedDependencies module => allowed modules
     * @param array<non-empty-string, list<non-empty-string>> $exemptImports       module => known-debt FQCNs
     */
    public function __construct(
        private string $rootNamespace,
        private array $allowedDependencies,
        private array $exemptImports = [],
    ) {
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

        $currentModule = $this->moduleOf($currentNamespace);

        if ($currentModule === null) {
            return [];
        }

        if (! array_key_exists($currentModule, $this->allowedDependencies)) {
            return [];
        }

        $importedClass = $node->name->toString();

        $importedModule = $this->moduleOf($importedClass);

        if ($importedModule === null) {
            return [];
        }

        if (! array_key_exists($importedModule, $this->allowedDependencies)) {
            return [];
        }

        if ($importedModule === $currentModule) {
            return [];
        }

        $allowedModules = $this->allowedDependencies[$currentModule];

        if (in_array($importedModule, $allowedModules, true)) {
            return [];
        }

        if (in_array($importedClass, $this->exemptImports[$currentModule] ?? [], true)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Module %s must not depend on module %s (imports %s). Allowed dependencies: %s.',
                $currentModule,
                $importedModule,
                $importedClass,
                $this->describeAllowed($allowedModules),
            ))->identifier('bluenostrum.module.forbiddenDependency')->build(),
        ];
    }

    /** @param list<non-empty-string> $allowedModules */
    private function describeAllowed(array $allowedModules): string
    {
        if ($allowedModules === []) {
            return 'none';
        }

        return implode(', ', $allowedModules);
    }

    private function moduleOf(string $className): string|null
    {
        $prefix = $this->rootNamespace . '\\';

        if (! str_starts_with($className, $prefix)) {
            return null;
        }

        $remainder = substr($className, strlen($prefix));

        $separatorPosition = strpos($remainder, '\\');

        if ($separatorPosition === false) {
            return null;
        }

        return substr($remainder, 0, $separatorPosition);
    }
}
