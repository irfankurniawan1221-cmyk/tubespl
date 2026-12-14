<?php
/**
 * Konfigurasi aplikasi.
 *
 * Sesuaikan bagian 'db' dengan pengaturan MySQL di MAMP:
 *   - MAMP macOS  : host 'localhost', port 8889, user 'root', password 'root'
 *   - MAMP Windows: host 'localhost', port 3306, user 'root', password 'root'
 *   - XAMPP       : host 'localhost', port 3306, user 'root', password ''  (kosong)
 *
 * Nilai juga bisa ditimpa lewat environment variable (DB_HOST, DB_PORT, dst.).
 */

$env = static function (string $key, $default) {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    'app' => [
        'name'     => 'CalorieTrack',
        // true  = tampilkan detail error (saat development)
        // false = tampilkan pesan umum (saat demo / produksi)
        'debug'    => filter_var($env('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
        // WITA. Ganti 'Asia/Jakarta' untuk WIB atau 'Asia/Jayapura' untuk WIT.
        'timezone' => $env('APP_TIMEZONE', 'Asia/Makassar'),
        'per_page_options' => [10, 25, 50],
        'genders'  => ['Laki-laki', 'Perempuan'],
        'log_file' => __DIR__ . '/../storage/logs/app.log',
    ],

    'db' => [
        'host'   => $env('DB_HOST', 'localhost'),
        'port'   => (int) $env('DB_PORT', 3306),
        'name'   => $env('DB_NAME', 'calorie_management'),
        'user'   => $env('DB_USER', 'root'),
        'pass'   => $env('DB_PASS', ''),
        'socket' => $env('DB_SOCKET', null),
    ],

    // Batas validasi (Phase 7 - input validation)
    'limits' => [
        'max_item_calories' => 10000,   // kcal per item makanan/aktivitas
        'max_items_per_type' => 30,     // baris detail per jenis dalam satu catatan
        'notes_max_length'  => 500,
    ],
];
