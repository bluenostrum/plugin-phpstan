<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use Bluenostrum\Composer\Project;
use RuntimeException;

use function array_map;
use function is_array;
use function is_file;
use function is_string;
use function json_encode;
use function sprintf;
use function str_ends_with;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * The PHPStan extensions the installed bluenostrum packages declare under extra.phpstan.includes,
 * the key phpstan/extension-installer reads. This package is left out, its extension being
 * included first on its own, and so are packages outside bluenostrum, which the shared extension
 * includes by hand where it wants them.
 *
 * @internal Not part of the package's API; the phpstan command is.
 */
final readonly class PackageExtensions
{
    /** The vendor whose packages may declare extensions to include. */
    private const string VENDOR = 'bluenostrum/';

    /** This package, whose extension is included on its own. */
    private const string PACKAGE = 'bluenostrum/plugin-phpstan';

    private function __construct(
        private Project $project,
    ) {
    }

    /**
     * One include a package declares, as a path relative to the root.
     *
     * @throws RuntimeException When it is no .neon file inside the package or is missing.
     */
    private function extension(string $name, mixed $include): string
    {
        $relative = is_string($include) ? Project::relative($include) : null;

        if ($relative === null || $relative === '' || ! str_ends_with($relative, '.neon')) {
            throw new RuntimeException(sprintf(
                '%s declares %s under extra.phpstan.includes, which is no .neon file inside the package:'
                . ' update or reinstall it.',
                $name,
                json_encode($include, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            ));
        }

        $path = sprintf('%s/%s/%s', $this->project->vendor(), $name, $relative);

        if (! is_file($this->project->root . '/' . $path)) {
            throw new RuntimeException(sprintf(
                '%s declares %s under extra.phpstan.includes, which does not exist: reinstall it.',
                $name,
                $path,
            ));
        }

        return $path;
    }

    /** @return array<mixed> the value when it is an array, else none */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * The extensions of the project's installed packages, as root-relative paths keyed to the
     * package declaring each, in the order Composer lists the packages; none before an install.
     *
     * @return array<string, string>
     *
     * @throws RuntimeException When installed.json is unreadable, or a declared extension is no
     *                          .neon file inside the package or is missing.
     */
    public static function of(Project $project): array
    {
        return new self($project)->read();
    }

    /**
     * @return array<string, string>
     *
     * @throws RuntimeException
     */
    private function read(): array
    {
        $extensions = [];

        foreach ($this->project->installed() as $package) {
            $name = $package['name'] ?? null;

            if (! is_string($name) || ! str_starts_with($name, self::VENDOR) || $name === self::PACKAGE) {
                continue;
            }

            $phpstan = $this->map($this->map($package['extra'] ?? null)['phpstan'] ?? null);

            $paths = array_map(
                fn (mixed $include): string => $this->extension($name, $include),
                $this->map($phpstan['includes'] ?? null),
            );

            foreach ($paths as $path) {
                $extensions[$path] = $name;
            }
        }

        return $extensions;
    }
}
