<?php

declare(strict_types=1);

namespace App\Exceptions;

class MethodNotAllowedException extends AppException
{
    public function __construct(string $message = 'Metode request tidak diizinkan untuk halaman ini.')
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return 405;
    }
}
