<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Composer;

use Bluenostrum\PhpStan\Configuration;
use Bluenostrum\PhpStan\Project;
use Composer\Composer;
use Composer\EventDispatcher\EventSubscriberInterface;
use Composer\IO\IOInterface;
use Composer\Plugin\Capability\CommandProvider;
use Composer\Plugin\Capable;
use Composer\Plugin\PluginInterface;
use Composer\Script\Event;
use Composer\Script\ScriptEvents;
use Override;
use RuntimeException;

use function getcwd;
use function sprintf;

/**
 * The Composer plugin: provides the phpstan command to every repository that installs the
 * package, and writes the repository's phpstan.neon after each install or update, so editors find
 * the configuration the command runs with.
 */
final class Plugin implements PluginInterface, Capable, EventSubscriberInterface
{
    #[Override]
    public function activate(Composer $composer, IOInterface $io): void
    {
    }

    #[Override]
    public function deactivate(Composer $composer, IOInterface $io): void
    {
    }

    /**
     * Writes phpstan.neon for the project Composer runs in; a composer.json the command would
     * refuse (InvalidSettings, or one it cannot read) is reported as a warning and leaves the
     * install alone.
     */
    public function generate(Event $event): void
    {
        $root = getcwd();

        try {
            Configuration::write(Project::at($root === false ? '.' : $root));
        } catch (RuntimeException $runtimeException) {
            $event->getIO()->writeError(sprintf(
                '<warning>%s was not written: %s</warning>',
                Configuration::FILE,
                $runtimeException->getMessage(),
            ));
        }
    }

    /** @return array<class-string, class-string> */
    #[Override]
    public function getCapabilities(): array
    {
        return [CommandProvider::class => Commands::class];
    }

    /** @return array<string, string> */
    #[Override]
    public static function getSubscribedEvents(): array
    {
        return [
            ScriptEvents::POST_INSTALL_CMD => 'generate',
            ScriptEvents::POST_UPDATE_CMD => 'generate',
        ];
    }

    #[Override]
    public function uninstall(Composer $composer, IOInterface $io): void
    {
    }
}
