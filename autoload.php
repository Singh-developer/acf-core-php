<?php

/**
 * ACF for Core PHP — Autoloader
 *
 * Zero-dependency PSR-4-style autoloader. Just require this one file
 * and every class under the ACF\ namespace becomes available.
 *
 *     require_once '/path/to/acf-core-php/autoload.php';
 *
 * If your project already uses Composer, you can skip this file and
 * use the included composer.json instead.
 */

spl_autoload_register(function (string $class) {
    $prefix = 'ACF\\';
    $baseDir = __DIR__ . '/src/';

    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return; // Not an ACF class — let other autoloaders handle it.
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
