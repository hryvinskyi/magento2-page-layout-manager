<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

/**
 * Standalone bootstrap for this module's unit tests
 *
 * The classes under test run against Composer's autoloader, without booting Magento, and need no generated class.
 * The module's namespace is read from its own composer.json, so the bootstrap works from app/code, from vendor and from
 * a standalone checkout.
 */

$autoloadCandidates = [
    __DIR__ . '/../../../../autoload.php', // vendor/<v>/<m>/Test/Unit -> vendor/autoload.php
    __DIR__ . '/../../vendor/autoload.php', // module run standalone
    __DIR__ . '/../../../../../../vendor/autoload.php', // app/code/<V>/<M>/Test/Unit -> root vendor
];

$loader = null;
foreach ($autoloadCandidates as $candidate) {
    if (file_exists($candidate)) {
        $loader = require $candidate;
        break;
    }
}

if (!$loader instanceof \Composer\Autoload\ClassLoader) {
    throw new \RuntimeException('Unable to locate Composer autoloader for the test bootstrap.');
}

$moduleDir = dirname(__DIR__, 2);
$manifest = json_decode((string)file_get_contents($moduleDir . '/composer.json'), true);
$autoload = is_array($manifest) ? ($manifest['autoload'] ?? null) : null;
$psr4 = is_array($autoload) ? ($autoload['psr-4'] ?? null) : null;
foreach (is_array($psr4) ? $psr4 : [] as $namespace => $path) {
    if (is_string($namespace) && is_string($path)) {
        $loader->addPsr4($namespace, $moduleDir . '/' . $path);
    }
}
