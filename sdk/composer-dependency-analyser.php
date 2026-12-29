<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration())
    ->addPathToScan(__DIR__ . '/bin/dagger-module', isDev: false)
    ->addPathToScan(__DIR__ . '/scripts', isDev: false)
    // The analyser misses the imports of a class that has a constant named NAMESPACE.
    ->ignoreErrorsOnPackage('nette/php-generator', [ErrorType::PROD_DEPENDENCY_ONLY_IN_DEV]);
