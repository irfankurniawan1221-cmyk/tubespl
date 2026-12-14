<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembuat URL. Base path dideteksi dari lokasi index.php sehingga aplikasi
 * bisa diletakkan di subfolder mana pun di htdocs MAMP.
 */
final class Url
{
    private static string $basePath = '';

    public static function setBasePath(string $basePath): void
    {
        $basePath = str_replace('\\', '/', $basePath);
        self::$basePath = rtrim($basePath, '/');
    }

    public static function detectFrom(Request $request): void
    {
        $script = (string) $request->server('SCRIPT_NAME', '');
        self::setBasePath($script === '' ? '' : dirname($script));
    }

    /** URL ke route, contoh: Url::to('records/edit', ['id' => 3]). */
    public static function to(string $route = 'dashboard', array $params = []): string
    {
        $params = array_filter($params, static fn ($v) => $v !== null && $v !== '');
        $query = $route === 'dashboard' && $params === []
            ? ''
            : '?' . http_build_query(['r' => $route] + $params);
        return self::$basePath . '/index.php' . $query;
    }

    /** URL ke file statis di folder assets. */
    public static function asset(string $path): string
    {
        $file = BASE_PATH . '/assets/' . ltrim($path, '/');
        $version = is_file($file) ? (string) filemtime($file) : '1';
        return self::$basePath . '/assets/' . ltrim($path, '/') . '?v=' . $version;
    }
}
