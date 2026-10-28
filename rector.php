<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\CodingStyle\Rector\String_\UseClassKeywordForClassNameResolutionRector;
use Rector\Privatization\Rector\Class_\FinalizeTestCaseClassRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withRootFiles()
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
    )
    ->withRules([
        FinalizeTestCaseClassRector::class,
    ])
    ->withSkip([
        __DIR__ . '/data/*',
        // Generated lookup keys are lowercased Class::method strings, not class references.
        UseClassKeywordForClassNameResolutionRector::class => [
            __DIR__ . '/src/BuiltInSensitiveParameters.php',
        ],
    ]);
