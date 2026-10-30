<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

$config = new Configuration();

// The rules run inside PHPStan, whose package ships nikic/php-parser; a
// consumer gets the parser with phpstan/phpstan, and requiring it here would
// install a second copy. It stays in require-dev for
// bin/generate-sensitive-parameters, which parses the php-src stubs on its own.
$config->ignoreErrorsOnPackage('nikic/php-parser', [ErrorType::DEV_DEPENDENCY_IN_PROD]);

// The Doctrine mapping, PHPUnit and Webmozart rules match those classes in
// the analysed code and only name them through ::class, which never
// autoloads them, so a consumer needs none of the packages to run the rules.
$config->ignoreErrorsOnPackages(
    ['doctrine/orm', 'phpunit/phpunit'],
    [ErrorType::DEV_DEPENDENCY_IN_PROD],
);
$config->ignoreErrorsOnPackage('webmozart/assert', [ErrorType::SHADOW_DEPENDENCY]);

// extension.neon includes these extensions by path; no PHP code references
// them, so the analyser cannot see the use.
$config->ignoreErrorsOnPackages(
    [
        'phpstan/phpstan-deprecation-rules',
        'phpstan/phpstan-doctrine',
        'phpstan/phpstan-phpunit',
        'phpstan/phpstan-strict-rules',
        'phpstan/phpstan-symfony',
        'phpstan/phpstan-webmozart-assert',
        'tomasvotruba/type-coverage',
    ],
    [ErrorType::UNUSED_DEPENDENCY],
);

// tests/Fixture/ holds the code the rule tests analyse, never run: it names
// vendors and classes that do not exist, miscases names on purpose, and uses
// extensions and packages only to give the rules something to report.
// Scoped to tests/Fixture/: a global ignore would hide the same errors in src/.
$config->ignoreErrorsOnPath(
    __DIR__ . '/tests/Fixture',
    [ErrorType::UNKNOWN_CLASS, ErrorType::SHADOW_DEPENDENCY],
);

return $config;
