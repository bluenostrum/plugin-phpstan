<?php

declare(strict_types=1);

namespace Bluenostrum\PhpStan;

use JsonException;
use RuntimeException;

use function array_map;
use function explode;
use function file_get_contents;
use function implode;
use function is_array;
use function is_file;
use function is_readable;
use function is_string;
use function json_decode;
use function json_encode;
use function sprintf;
use function str_ends_with;
use function str_replace;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * The project PHPStan runs on: its composer.json, the settings under extra.bluenostrum.phpstan and
 * the paths under extra.bluenostrum.exclude, which every tool leaves alone.
 *
 * @internal Not part of the package's API; the phpstan command is.
 */
final readonly class Project
{
    /** Where Composer lists the installed packages, relative to the root. */
    private const string INSTALLED = 'vendor/composer/installed.json';

    /** The vendor whose packages may declare extensions to include. */
    private const string VENDOR = 'bluenostrum/';

    /** This package, whose extension is included on its own. */
    private const string PACKAGE = 'bluenostrum/plugin-phpstan';

    /** @param array<mixed> $composer */
    private function __construct(
        public string $root,
        private array $composer,
    ) {
    }

    public static function at(string $root): self
    {
        $file = $root . '/composer.json';

        if (! is_readable($file)) {
            throw new RuntimeException(
                sprintf('No readable composer.json in %s; run it from the project root.', $root),
            );
        }

        return new self($root, self::decode($file));
    }

    /** @return array<mixed> what extra.bluenostrum holds, or nothing */
    private function bluenostrum(): array
    {
        return $this->map($this->map($this->composer['extra'] ?? null)['bluenostrum'] ?? null);
    }

    /**
     * A JSON file's object.
     *
     * @return array<mixed>
     *
     * @throws RuntimeException When the file is unreadable or holds no JSON object.
     */
    private static function decode(string $file): array
    {
        $json = is_readable($file) ? file_get_contents($file) : false;

        if ($json === false) {
            throw new RuntimeException(sprintf('%s is not readable.', $file));
        }

        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(
                sprintf('%s is not valid JSON.', $file),
                $jsonException->getCode(),
                previous: $jsonException,
            );
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(sprintf('%s is not a JSON object.', $file));
        }

        return $decoded;
    }

    /**
     * What extra.bluenostrum.exclude holds, the paths every tool leaves alone, or null when
     * composer.json sets nothing there.
     */
    public function exclude(): mixed
    {
        return $this->bluenostrum()['exclude'] ?? null;
    }

    public function file(): string
    {
        return $this->root . '/composer.json';
    }

    /** @return array<mixed> the value when it is an array, else none */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * One include a package declares, as a path relative to the root.
     *
     * @throws RuntimeException When it is no .neon file inside the package or is missing.
     */
    private function packageExtension(string $name, mixed $include): string
    {
        $relative = is_string($include) ? self::relative($include) : null;

        if ($relative === null || $relative === '' || ! str_ends_with($relative, '.neon')) {
            throw new RuntimeException(sprintf(
                '%s declares %s under extra.phpstan.includes, which is no .neon file inside the package:'
                . ' update or reinstall it.',
                $name,
                json_encode($include, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            ));
        }

        $path = sprintf('vendor/%s/%s', $name, $relative);

        if (! is_file($this->root . '/' . $path)) {
            throw new RuntimeException(sprintf(
                '%s declares %s under extra.phpstan.includes, which does not exist: reinstall it.',
                $name,
                $path,
            ));
        }

        return $path;
    }

    /**
     * The PHPStan extensions the installed bluenostrum packages declare under extra.phpstan.includes,
     * the key phpstan/extension-installer reads, as root-relative paths keyed to the package
     * declaring each, in the order Composer lists the packages. Read from
     * vendor/composer/installed.json; nothing when the project has none installed. This package is
     * left out, its extension being included first on its own, and so are packages outside
     * bluenostrum, which the shared extension includes by hand where it wants them.
     *
     * @return array<string, string>
     *
     * @throws RuntimeException When installed.json is unreadable, or a declared extension is no
     *                          .neon file inside the package or is missing.
     */
    public function packageExtensions(): array
    {
        $file = $this->root . '/' . self::INSTALLED;

        if (! is_file($file)) {
            return [];
        }

        $packages = array_map($this->map(...), $this->map(self::decode($file)['packages'] ?? null));

        $extensions = [];

        foreach ($packages as $package) {
            $name = $package['name'] ?? null;

            if (! is_string($name) || ! str_starts_with($name, self::VENDOR) || $name === self::PACKAGE) {
                continue;
            }

            $phpstan = $this->map($this->map($package['extra'] ?? null)['phpstan'] ?? null);

            $paths = array_map(
                fn (mixed $include): string => $this->packageExtension($name, $include),
                $this->map($phpstan['includes'] ?? null),
            );

            foreach ($paths as $path) {
                $extensions[$path] = $name;
            }
        }

        return $extensions;
    }

    /**
     * A path relative to the project root, "./src/", "src/." and "src" alike, or null when it is
     * absolute or climbs out with "..". The root itself is "".
     */
    public static function relative(string $path): string|null
    {
        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, '/')) {
            return null;
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return null;
            }

            if ($segment === '' || $segment === '.') {
                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /** What extra.bluenostrum.phpstan holds, or null when composer.json sets nothing there. */
    public function settings(): mixed
    {
        return $this->bluenostrum()[Settings::KEY] ?? null;
    }
}
