<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Induk semua exception aplikasi. Pesan di dalamnya aman ditampilkan ke pengguna.
 */
class AppException extends RuntimeException
{
    /** HTTP status yang sesuai untuk exception ini. */
    public function getStatusCode(): int
    {
        return 500;
    }
}
