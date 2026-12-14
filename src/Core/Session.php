<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembungkus session: flash message, old input, token CSRF, dan profil aktif.
 * Menerima referensi ke array penyimpanan ($_SESSION di web, array biasa saat pengujian).
 */
final class Session
{
    private const FLASH_KEY = '_flash';
    private const OLD_KEY = '_old';
    private const CSRF_KEY = '_csrf_token';
    private const ACTIVE_USER_KEY = 'active_user_id';

    private array $storage;

    public function __construct(array &$storage)
    {
        $this->storage = &$storage;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->storage[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->storage[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->storage[$key]);
    }

    /** Pesan satu kali tampil: type = success | error | info. */
    public function flash(string $type, string $message): void
    {
        $this->storage[self::FLASH_KEY][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public function pullFlashes(): array
    {
        $flashes = $this->storage[self::FLASH_KEY] ?? [];
        unset($this->storage[self::FLASH_KEY]);
        return $flashes;
    }

    public function csrfToken(): string
    {
        if (empty($this->storage[self::CSRF_KEY])) {
            $this->storage[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }
        return $this->storage[self::CSRF_KEY];
    }

    public function isValidCsrf(mixed $token): bool
    {
        return is_string($token)
            && !empty($this->storage[self::CSRF_KEY])
            && hash_equals($this->storage[self::CSRF_KEY], $token);
    }

    public function activeUserId(): ?int
    {
        $id = $this->storage[self::ACTIVE_USER_KEY] ?? null;
        return is_int($id) ? $id : null;
    }

    public function setActiveUserId(?int $userId): void
    {
        if ($userId === null) {
            unset($this->storage[self::ACTIVE_USER_KEY]);
            return;
        }
        $this->storage[self::ACTIVE_USER_KEY] = $userId;
    }
}
