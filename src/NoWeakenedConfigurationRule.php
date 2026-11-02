<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Rule;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\Container;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_map;
use function get_debug_type;

/**
 * Fails the analysis, with errors that cannot be ignored, when the configuration PHPStan runs
 * with is weaker than the shared one: ConfigurationAudit compares the rules that run and the
 * parameters PHPStan built, after every include, override and command-line option, against
 * ConfigurationReference. Runs once per analysis, on the data AnalysedFileCollector collects.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class NoWeakenedConfigurationRule implements Rule
{
    private const string IDENTIFIER = 'bluenostrum.configuration.weakened';

    public function __construct(
        private Container $container,
    ) {
    }

    private static function error(string $message, string|null $file): IdentifierRuleError
    {
        $builder = RuleErrorBuilder::message($message)
            ->identifier(self::IDENTIFIER)
            ->nonIgnorable();

        if ($file === null) {
            return $builder->build();
        }

        return $builder->file($file)->build();
    }

    #[Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    /**
     * @param CollectedDataNode $node
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $configuration = ConfigurationAudit::againstReference();
        $parameters    = $this->container->getParameters();
        $file          = $configuration->reportedFile($parameters);
        $rules         = array_map(
            get_debug_type(...),
            $this->container->getServicesByTag('phpstan.rules.rule'),
        );

        return array_map(
            static fn (string $message): IdentifierRuleError => self::error($message, $file),
            $configuration->weakenings($parameters, $rules),
        );
    }
}
