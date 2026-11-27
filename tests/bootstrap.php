<?php
/**
 * Canyon Framework - PHPUnit bootstrap.
 *
 * Loads Composer's autoloader, defines base paths, seeds the test env and
 * boots the kernel. Never touches the historic (nonexistent) app/Core/Application
 * path - the autoloader provides Canyon\Core\Application.
 */

if (!defined('CANYON_BASE_PATH')) {
    // Standalone checkout without config.php = its own application root.
    define('CANYON_BASE_PATH', realpath(__DIR__ . '/..') ?: __DIR__ . '/..');
}
if (!defined('CANYON_APP_PATH')) {
    define('CANYON_APP_PATH', CANYON_BASE_PATH . '/app');
}
if (!defined('CANYON_CONFIG_PATH')) {
    define('CANYON_CONFIG_PATH', CANYON_BASE_PATH . '/config');
}
if (!defined('CANYON_RESOURCES_PATH')) {
    define('CANYON_RESOURCES_PATH', CANYON_BASE_PATH . '/resources');
}
if (!defined('CANYON_STORAGE_PATH')) {
    define('CANYON_STORAGE_PATH', CANYON_BASE_PATH . '/storage');
}

// Composer autoloader (Canyon\Core* -> components/core/src, Canyon* -> app/).
if (!is_file(CANYON_BASE_PATH . '/vendor/autoload.php')) {
    fwrite(STDERR, 'Canyon test bootstrap: vendor/autoload.php not found.' . PHP_EOL
        . 'Run `composer install` before executing the test suite.' . PHP_EOL);
    exit(1);
}
require CANYON_BASE_PATH . '/vendor/autoload.php';

// Framework helpers (env(), base_url(), storage_path(), ...).
require CANYON_APP_PATH . '/Helpers/env.php';

// Storage dirs the kernel may touch while bootstrapping.
foreach (['logs', 'cache', 'sessions'] as $directory) {
    $path = CANYON_STORAGE_PATH . '/' . $directory;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
}

// Seed the test env BEFORE the kernel boots (defaults used by
// Application::init() / env() must be the test values, not production).
$_ENV['APP_ENV'] = 'testing';
$_ENV['APP_DEBUG'] = 'false';
$_ENV['APP_NAME'] = 'Canyon Test';

// Boot the kernel (Application::init() builds the shared view data,
// including the CSRF token). Kernel defaults are read before config.php.
\Canyon\Core\Application::init();

// Mirror the runtime values the kernel inspected back into constants.
if (!defined('CANYON_ENV')) {
    define('CANYON_ENV', $_ENV['APP_ENV'] ?? 'production');
}
if (!defined('CANYON_DEBUG')) {
    define('CANYON_DEBUG', ($_ENV['APP_DEBUG'] ?? 'false') === 'true');
}
