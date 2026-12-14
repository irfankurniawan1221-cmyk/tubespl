<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * Dilempar ketika aksi melanggar business rule (mis. BR-11 user yang masih punya record).
 */
class BusinessRuleException extends AppException
{
    public function getStatusCode(): int
    {
        return 409;
    }
}
