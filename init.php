<?php
/**
 * File inisialisasi (bukan framework): dipakai oleh index.php (web) dan tests/run.php (pengujian).
 * Tugasnya: memuat konfigurasi, mendaftarkan autoloader PSR-4 sederhana,
 * mengatur timezone, dan memuat helper untuk view.
 */

declare(strict_types=1);

define('BASE_PATH', __DIR__);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Aplikasi ini membutuhkan PHP 8.1 atau lebih baru. Versi saat ini: ' . PHP_VERSION);
}

// Autoloader: App\Core\Router -> src/Core/Router.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$config = require BASE_PATH . '/config/config.php';

date_default_timezone_set($config['app']['timezone']);

require BASE_PATH . '/src/helpers.php';

return $config;
