<?php

declare(strict_types=1);

namespace App\Exceptions;

use Throwable;

/**
 * Membungkus mysqli_sql_exception agar detail teknis tidak bocor ke pengguna.
 * Kode error MySQL asli tetap tersedia lewat getDbErrorCode().
 */
class DatabaseException extends AppException
{
    public const DUPLICATE_KEY = 1062;
    public const FK_PARENT_ROW = 1451; // baris masih direferensikan (tidak bisa dihapus)
    public const FK_CHILD_ROW  = 1452; // referensi ke baris yang tidak ada

    public function __construct(
        string $message = 'Terjadi kesalahan pada database.',
        private int $dbErrorCode = 0,
        ?Throwable $previous = null,
        private bool $connectionError = false
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getDbErrorCode(): int
    {
        return $this->dbErrorCode;
    }

    public function isDuplicateKey(): bool
    {
        return $this->dbErrorCode === self::DUPLICATE_KEY;
    }

    public function isForeignKeyViolation(): bool
    {
        return in_array($this->dbErrorCode, [self::FK_PARENT_ROW, self::FK_CHILD_ROW], true);
    }

    public function isConnectionError(): bool
    {
        return $this->connectionError;
    }

    public function getStatusCode(): int
    {
        return $this->connectionError ? 503 : 500;
    }
}
