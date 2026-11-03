<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

use Bluenostrum\PhpStan\Composer\Commands;
use Bluenostrum\PhpStan\Composer\PhpstanCommand;
use Bluenostrum\PhpStan\Composer\Plugin;
use Composer\Composer;
use Composer\IO\NullIO;
use Composer\Plugin\Capability\CommandProvider;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function array_map;
use function get_debug_type;

#[CoversClass(Plugin::class)]
#[CoversClass(Commands::class)]
final class PluginTest extends TestCase
{
    #[TestDox('The plugin provides the phpstan command and does nothing on activation')]
    public function testProvidesThePhpstanCommand(): void
    {
        $plugin = new Plugin();

        $composer = new Composer();

        $plugin->activate($composer, new NullIO());

        $plugin->deactivate($composer, new NullIO());

        $plugin->uninstall($composer, new NullIO());

        Assert::assertSame([CommandProvider::class => Commands::class], $plugin->getCapabilities());

        Assert::assertSame([PhpstanCommand::class], array_map(get_debug_type(...), new Commands()->getCommands()));

        Assert::assertSame('phpstan', new PhpstanCommand()->getName());
    }
}
