<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Template renderer berbasis file PHP di folder views/.
 * Setiap template di-render ke string (output buffering), lalu dibungkus layout.
 */
final class View
{
    /** Data yang tersedia di semua template (mis. profil aktif, flash). */
    private array $shared = [];

    public function __construct(private string $viewsPath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = $this->renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }
        return $this->renderFile($layout, $data + ['content' => $content]);
    }

    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile('partials/' . $template, $data);
    }

    /** Escape HTML untuk mencegah XSS. */
    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function renderFile(string $template, array $data): string
    {
        if (!preg_match('#^[a-z0-9_/\-]+$#i', $template) || str_contains($template, '..')) {
            throw new RuntimeException('Nama template tidak valid: ' . $template);
        }
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('Template tidak ditemukan: ' . $template);
        }

        $view = $this; // tersedia di template untuk memanggil $view->partial(...)
        extract($this->shared + $data, EXTR_SKIP);

        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
