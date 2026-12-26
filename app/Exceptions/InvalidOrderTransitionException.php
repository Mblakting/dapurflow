<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidOrderTransitionException extends RuntimeException
{
    public function __construct(public string $fromStatus, public string $toStatus)
    {
        parent::__construct("Transisi pesanan tidak valid: {$fromStatus} -> {$toStatus}.");
    }
}
