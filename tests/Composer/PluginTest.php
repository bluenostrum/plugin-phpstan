<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

use Bluenostrum\PhpStan\Composer\Commands;
use Bluenostrum\PhpStan\Composer\PhpstanCommand;
use Bluenostrum\PhpStan\Composer\Plugin;
use Bluenostrum\PhpStan\Tests\TemporaryProject;
use Composer\Composer;
use Composer\IO\BufferIO;
use Composer\IO\NullIO;
use Composer\Plugin\Capability\CommandProvider;
use Composer\Script\Event;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function array_map;
use function chdir;
use function get_debug_type;
use function getcwd;

#[CoversClass(Plugin::class)]
#[CoversClass(Commands::class)]
final class PluginTest extends TestCase
{
    /** Runs the plugin's install handler from the project's root, with the working directory put back after. */
    private function generate(TemporaryProject $project, BufferIO $io): void
    {
        $workingDirectory = getcwd();

        Assert::assertIsString($workingDirectory);

        chdir($project->root);

        try {
            new Plugin()->generate(new Event('post-install-cmd', new Composer(), $io));
        } finally {
            chdir($workingDirectory);
        }
    }

    #[TestDox('The plugin provides the phpstan command, generates after an install, and does nothing on activation')]
    public function testProvidesThePhpstanCommand(): void
    {
        $plugin = new Plugin();

        $composer = new Composer();

        $plugin->activate($composer, new NullIO());

        $plugin->deactivate($composer, new NullIO());

        $plugin->uninstall($composer, new NullIO());

        Assert::assertSame([CommandProvider::class => Commands::class], $plugin->getCapabilities());

        Assert::assertSame(
            ['post-install-cmd' => 'generate', 'post-update-cmd' => 'generate'],
            Plugin::getSubscribedEvents(),
        );

        Assert::assertSame([PhpstanCommand::class], array_map(get_debug_type(...), new Commands()->getCommands()));

        Assert::assertSame('phpstan', new PhpstanCommand()->getName());
    }

    #[TestDox('An install reports a composer.json it cannot read as a warning and goes on')]
    public function testReportsAnUnreadableComposerJsonAsAWarning(): void
    {
        $project = new TemporaryProject();

        $project->write('composer.json', '{');

        $io = new BufferIO();

        $this->generate($project, $io);

        Assert::assertFileDoesNotExist($project->root . '/phpstan.neon');

        Assert::assertSame(
            '<warning>phpstan.neon was not written: ' . $project->root
            . "/composer.json is not valid JSON.</warning>\n",
            $io->getOutput(),
        );
    }

    #[TestDox('An install reports settings it cannot write phpstan.neon from as a warning and goes on')]
    public function testReportsWeakenedSettingsAsAWarning(): void
    {
        $project = new TemporaryProject();

        $project->settings(['level' => 5]);

        $io = new BufferIO();

        $this->generate($project, $io);

        Assert::assertFileDoesNotExist($project->root . '/phpstan.neon');

        Assert::assertSame(
            '<warning>phpstan.neon was not written: ' . $project->root
            . "/composer.json weakens the PHPStan configuration:\n"
            . '- extra.bluenostrum.phpstan.level is no setting: the settings are paths, excludePaths, ignoreErrors,'
            . " stubFiles, includes, rules and services.</warning>\n",
            $io->getOutput(),
        );
    }

    #[TestDox('An install writes phpstan.neon at the root')]
    public function testWritesTheConfigurationAfterAnInstall(): void
    {
        $project = new TemporaryProject();

        $project->composer(['name' => 'acme/app']);

        $io = new BufferIO();

        $this->generate($project, $io);

        Assert::assertFileExists($project->root . '/phpstan.neon');

        Assert::assertSame('', $io->getOutput());
    }
}
