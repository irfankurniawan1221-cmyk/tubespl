<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Dilempar ketika halaman butuh profil aktif tetapi belum ada profil sama sekali.
 * App menangkapnya dan mengarahkan ke form pembuatan profil.
 */
class NoActiveUserException extends AppException
{
    public function __construct(string $message = 'Buat profil pengguna terlebih dahulu untuk mulai mencatat kalori.')
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return 303;
    }
}
