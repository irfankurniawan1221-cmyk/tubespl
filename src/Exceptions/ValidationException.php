<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Dilempar ketika input tidak lolos validasi. Membawa daftar error per field.
 */
class ValidationException extends AppException
{
    /** @param array<string, string> $errors */
    public function __construct(private array $errors, string $message = 'Data yang dimasukkan belum valid.')
    {
        parent::__construct($message);
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getStatusCode(): int
    {
        return 422;
    }
}
