<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan\Composer;

use Bluenostrum\Composer\Project;
use Bluenostrum\PhpStan\Configuration;
use Composer\Command\BaseCommand;
use Composer\Util\Platform;
use Composer\Util\ProcessExecutor;
use Override;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function getcwd;
use function is_file;
use function is_string;
use function sprintf;

use const PHP_BINARY;

/**
 * composer phpstan: writes the project's var/phpstan.neon from the shared extension.neon and
 * extra.bluenostrum.phpstan, then runs PHPStan on it; the root holds no tool file. The command line
 * is the package's: the project adds nothing to it, so nothing narrows the run; what a project adds
 * goes in its composer.json, where Settings refuses anything that would weaken the analysis.
 */
#[AsCommand(
    name: 'phpstan',
    description: 'Writes var/phpstan.neon from the shared configuration and composer.json, and runs PHPStan on it',
)]
final class PhpstanCommand extends BaseCommand
{
    /** @param ProcessExecutor|null $executor What runs PHPStan; Composer's own, writing to the IO, when null. */
    public function __construct(private readonly ProcessExecutor|null $executor = null)
    {
        parent::__construct();
    }

    /** The PHPStan executable under Composer's bin directory. */
    private function binary(mixed $binDir): string
    {
        return (is_string($binDir) ? $binDir : 'vendor/bin') . '/phpstan';
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $root = getcwd();

        try {
            Configuration::write(Project::at($root === false ? '.' : $root));
        } catch (RuntimeException $runtimeException) {
            $this->getIO()->writeError($runtimeException->getMessage());

            return Command::INVALID;
        }

        $phpstan = $this->binary($this->requireComposer()->getConfig()->get('bin-dir'));

        if (! is_file($phpstan)) {
            $this->getIO()->writeError(sprintf('<error>%s is missing: run composer install.</error>', $phpstan));

            return Command::FAILURE;
        }

        Platform::putEnv('XDEBUG_MODE', 'off');

        return ($this->executor ?? new ProcessExecutor($this->getIO()))->executeTty([
            PHP_BINARY,
            $phpstan,
            'analyse',
            '--memory-limit',
            '2G',
            '--configuration',
            Configuration::FILE,
        ]);
    }
}
