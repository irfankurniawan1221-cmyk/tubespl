<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Representasi request HTTP. Membungkus $_GET, $_POST, dan $_SERVER
 * sehingga controller tidak mengakses superglobal secara langsung (mudah diuji).
 */
final class Request
{
    public function __construct(
        private string $method,
        private array $query = [],
        private array $body = [],
        private array $server = []
    ) {
        $this->method = strtoupper($method);
    }

    public static function fromGlobals(): self
    {
        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST, $_SERVER);
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /** Nama route dari parameter ?r=..., default 'dashboard'. */
    public function route(): string
    {
        $route = $this->query['r'] ?? 'dashboard';
        $route = is_string($route) ? trim($route, " /") : 'dashboard';
        return $route === '' ? 'dashboard' : $route;
    }

    /** Nilai dari query string (GET). */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** Nilai dari body (POST). */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    /** String bersih (di-trim) dari GET atau POST. */
    public function string(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? $default;
        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /** Integer positif dari GET atau POST, atau null jika tidak valid. */
    public function id(string $key = 'id'): ?int
    {
        $value = $this->body[$key] ?? $this->query[$key] ?? null;
        if (is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0) {
            return (int) $value;
        }
        return null;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function server(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }
}
