<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Tests\Composer;

use Bluenostrum\PhpStan\Composer\PhpstanCommand;
use Bluenostrum\PhpStan\Tests\TemporaryProject;
use Composer\Console\Application;
use Composer\Factory;
use Composer\IO\BufferIO;
use Composer\Util\Platform;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

use function chdir;
use function dirname;
use function getcwd;
use function sprintf;
use function str_replace;
use function symlink;

use const PHP_BINARY;

/**
 * Each test lays a project out the way a consumer installs the package, borrowing this
 * repository's vendor/bin and autoloader, and runs the command in this process from its root, as
 * "composer phpstan" runs it, and PHPStan with it in a child process.
 */
#[CoversClass(PhpstanCommand::class)]
final class PhpstanCommandTest extends TestCase
{
    private const string LEGACY = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nfinal class A\n{\n"
        . "    public function isNothing(mixed \$value): bool\n    {\n        return is_null(\$value);\n    }\n}\n";

    /**
     * Runs the command from the project's root in this process, as Composer would with the plugin
     * installed, PHPStan's output captured, and XDEBUG_MODE restored after it.
     */
    private function phpstan(TemporaryProject $project): Ran
    {
        $executor = new CapturingExecutor();

        $command = new PhpstanCommand($executor);

        $io = new BufferIO();

        $command->setApplication(new Application());

        $command->setIO($io);

        $command->setComposer(Factory::create($io, $project->root . '/composer.json', true, true));

        $directory = getcwd();

        $mode = Platform::getEnv('XDEBUG_MODE');

        chdir($project->root);

        try {
            $status = new CommandTester($command)->execute([]);
        } finally {
            chdir($directory === false ? '/' : $directory);

            $mode === false ? Platform::clearEnv('XDEBUG_MODE') : Platform::putEnv('XDEBUG_MODE', $mode);
        }

        return new Ran($status, $executor->output, $io->getOutput(), $executor->commands, $executor->xdebugMode);
    }

    /**
     * A project with one class is_null() leaves legacy, PHPStan installed as a consumer has it.
     *
     * @param array<string, mixed> $settings extra.bluenostrum.phpstan
     * @param list<mixed>          $exclude  extra.bluenostrum.exclude
     */
    private function project(
        array $settings = [],
        bool $phpstanInstalled = true,
        array $exclude = [],
    ): TemporaryProject {
        $project = new TemporaryProject();

        $project->composer([
            'autoload' => ['psr-4' => ['Acme\\' => 'src/']],
            'extra' => ['bluenostrum' => ['phpstan' => $settings, 'exclude' => $exclude]],
        ]);

        $project->write('src/A.php', self::LEGACY);

        $project->write('tests/.gitkeep', '');

        $project->write('vendor/composer/installed.json', '{"packages": []}');

        $repository = dirname(__DIR__, 2);

        $project->write(
            'vendor/autoload.php',
            sprintf("<?php\n\nreturn require '%s/vendor/autoload.php';\n", $repository),
        );

        if ($phpstanInstalled) {
            symlink($repository . '/vendor/bin', $project->root . '/vendor/bin');
        }

        return $project;
    }

    #[TestDox('exempts test classes from declaring checked exceptions, and no other test code')]
    public function testExemptsTestClassesFromDeclaringCheckedExceptions(): void
    {
        $project = $this->project(['includes' => ['extension.neon']]);

        $project->write(
            'extension.neon',
            "parameters:\n    exceptions:\n        checkedExceptionClasses:\n            - Acme\\Failure\n"
            . "        check:\n            missingCheckedExceptionInThrows: true\n",
        );

        $project->write(
            'src/Failure.php',
            "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nuse RuntimeException;\n\n"
            . "final class Failure extends RuntimeException\n{\n}\n",
        );

        $project->write(
            'src/Thrower.php',
            "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme;\n\nfinal class Thrower\n{\n"
            . "    /** @throws Failure */\n    public static function fail(): void\n    {\n"
            . "        throw new Failure();\n    }\n}\n",
        );

        foreach (['Helper', 'HelperTest'] as $class) {
            $project->write(
                'tests/' . $class . '.php',
                "<?php\n\ndeclare(strict_types=1);\n\nnamespace Acme\\Tests;\n\nuse Acme\\Thrower;\n\n"
                . 'final class ' . $class . "\n{\n    public function run(): void\n    {\n"
                . "        Thrower::fail();\n    }\n}\n",
            );
        }

        $ran = $this->phpstan($project);

        Assert::assertSame(1, $ran->status, $ran->phpstan . $ran->messages);

        $output = $ran->phpstan;

        Assert::assertStringContainsString('Helper::run() throws checked exception', $output);

        Assert::assertStringNotContainsString('HelperTest', $output);
    }

    #[TestDox('leaves out what the shared exclusions match, and nothing beside it sharing its name')]
    public function testLeavesOutTheSharedExclusions(): void
    {
        $project = $this->project(exclude: [['paths' => ['tests/Fixture', 'tests/Odd[1]'], 'reason' => 'R.']]);

        $legacy = [
            'tests/Fixture/Excluded.php',
            'tests/Odd[1]/Excluded.php',
            'tests/FixtureTest.php',
            'tests/Fixtures/Sibling.php',
            'tests/Odd1/Sibling.php',
        ];

        foreach ($legacy as $index => $file) {
            $project->write($file, str_replace('final class A', 'final class A' . $index, self::LEGACY));
        }

        $ran = $this->phpstan($project);

        Assert::assertSame(1, $ran->status, $ran->phpstan . $ran->messages);

        $output = $ran->phpstan;

        $reported = ['src/A.php', 'tests/FixtureTest.php', 'tests/Fixtures/Sibling.php', 'tests/Odd1/Sibling.php'];

        foreach ($reported as $file) {
            Assert::assertStringContainsString($file, $output);
        }

        Assert::assertStringNotContainsString('Excluded.php', $output);
    }

    #[TestDox('passes a project whose settings ignore the error for the file, and leaves var/phpstan.neon in place')]
    public function testPassesWhenTheSettingsIgnoreTheError(): void
    {
        $project = $this->project([
            'ignoreErrors' => [
                ['identifier' => 'bluenostrum.isNull.forbidden', 'paths' => ['src/A.php'], 'reason' => 'Kept.'],
            ],
        ]);

        $ran = $this->phpstan($project);

        Assert::assertSame(0, $ran->status, $ran->phpstan . $ran->messages);

        Assert::assertFileExists($project->root . '/var/phpstan.neon');
    }

    #[TestDox('fails without running PHPStan when the settings would weaken the configuration')]
    public function testRefusesWeakenedSettings(): void
    {
        $project = $this->project(['excludePaths' => [['paths' => ['src'], 'reason' => 'All of it.']]]);

        $ran = $this->phpstan($project);

        Assert::assertSame(2, $ran->status);

        Assert::assertSame(
            $project->root . "/composer.json weakens the PHPStan configuration:\n"
            . '- extra.bluenostrum.phpstan.excludePaths[0].paths holds "src", which covers all of src/: name the files'
            . " or directories inside it that need the exclusion.\n",
            $ran->messages,
        );

        Assert::assertFileDoesNotExist($project->root . '/var/phpstan.neon');
    }

    #[TestDox('reports the errors the shared rules find, PHPStan run on var/phpstan.neon with Xdebug off')]
    public function testReportsTheErrors(): void
    {
        $project = $this->project();

        $ran = $this->phpstan($project);

        Assert::assertSame(1, $ran->status, $ran->phpstan . $ran->messages);

        Assert::assertStringContainsString('is_null()', $ran->phpstan);

        Assert::assertSame(
            [
                [
                    PHP_BINARY,
                    $project->root . '/vendor/bin/phpstan',
                    'analyse',
                    '--memory-limit',
                    '2G',
                    '--configuration',
                    'var/phpstan.neon',
                ],
            ],
            $ran->commands,
        );

        Assert::assertSame('off', $ran->xdebugMode);
    }

    #[TestDox('fails naming the missing executable when PHPStan is not installed')]
    public function testRequiresPhpstanInstalled(): void
    {
        $project = $this->project(phpstanInstalled: false);

        $ran = $this->phpstan($project);

        Assert::assertSame(1, $ran->status);

        Assert::assertSame(
            $project->root . "/vendor/bin/phpstan is missing: run composer install.\n",
            $ran->messages,
        );

        Assert::assertSame([], $ran->commands);
    }
}
