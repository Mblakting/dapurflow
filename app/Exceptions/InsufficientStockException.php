<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public array $deficits)
    {
        parent::__construct('Stok bahan tidak mencukupi untuk memulai produksi.');
    }
}
