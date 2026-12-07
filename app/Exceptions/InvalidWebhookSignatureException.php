<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dipakai webhook payment gateway saat signature_key tidak cocok.
 * Controller memetakan exception ini ke HTTP 401 (PRD-Backend.md §6.1).
 */
class InvalidWebhookSignatureException extends RuntimeException
{
    public function __construct(string $message = 'Signature webhook tidak valid.')
    {
        parent::__construct($message);
    }
}
