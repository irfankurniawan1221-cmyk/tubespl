<?php

declare(strict_types=1);

namespace App\Exceptions;

class CsrfException extends AppException
{
    public function __construct(string $message = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.')
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return 419;
    }
}
